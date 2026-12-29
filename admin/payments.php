<?php
// admin/payments.php — Platform Payment, Commission & Manual Owner Payouts
session_start();
require_once '../config/config.php';
require_once '../includes/db.php';
require_once '../includes/auth_check.php';
require_once '../includes/helpers.php';
require_once '../includes/payment_gateway.php';

require_auth('admin');

$tab = $_GET['tab'] ?? 'transactions';
if (!in_array($tab, ['transactions', 'pending_payouts', 'completed_payouts'], true)) {
    $tab = 'transactions';
}

// Handle Admin Actions: Record Payout or Refund Payment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verify_csrf()) {
        flash_set('error', 'Invalid security token.');
        redirect('payments.php?tab=' . urlencode($tab));
    }

    if ($_POST['action'] === 'record_payout') {
        $payoutId = (int)($_POST['payout_id'] ?? 0);
        $txRef    = sanitize($_POST['transaction_ref'] ?? '');
        $payDate  = sanitize($_POST['payout_date'] ?? date('Y-m-d'));
        $notes    = sanitize($_POST['notes'] ?? '');

        if (!$payoutId || !$txRef || !$payDate) {
            flash_set('error', 'Transaction reference and payout date are required.');
        } else {
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare("SELECT id, payment_id, status FROM owner_payouts WHERE id = ? FOR UPDATE");
                $stmt->execute([$payoutId]);
                $payout = $stmt->fetch();

                if (!$payout || $payout['status'] !== 'pending') {
                    $pdo->rollBack();
                    flash_set('error', 'Payout record not found or already processed.');
                } else {
                    $pdo->prepare("
                        UPDATE owner_payouts
                        SET status = 'paid', transaction_ref = ?, payout_date = ?, notes = ?, processed_by = ?
                        WHERE id = ? AND status = 'pending'
                    ")->execute([$txRef, $payDate, $notes, (int)$_SESSION['user_id'], $payoutId]);

                    $pdo->prepare("UPDATE payments SET payout_status = 'paid' WHERE id = ?")
                        ->execute([$payout['payment_id']]);

                    $pdo->commit();
                    flash_set('success', 'Owner payout recorded successfully.');
                }
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                flash_set('error', 'Failed to record payout: ' . $e->getMessage());
            }
        }
        redirect('payments.php?tab=pending_payouts');
    }

    if ($_POST['action'] === 'refund_payment') {
        $paymentId = (int)($_POST['payment_id'] ?? 0);
        $stmt = $pdo->prepare("SELECT id, gateway_payment_id, amount, status FROM payments WHERE id = ?");
        $stmt->execute([$paymentId]);
        $p = $stmt->fetch();

        if (!$p || $p['status'] !== 'success') {
            flash_set('error', 'Only successful payments can be refunded.');
        } else {
            $refundId = 'rfnd_sim_' . bin2hex(random_bytes(5));
            if (!empty($p['gateway_payment_id']) && strpos(RAZORPAY_KEY_ID, 'YOUR_KEY_ID') === false) {
                $res = create_razorpay_refund($p['gateway_payment_id']);
                if ($res && !empty($res['id'])) {
                    $refundId = $res['id'];
                }
            }

            $pdo->prepare("
                UPDATE payments
                SET status = 'refunded', payout_status = 'not_applicable', refund_id = ?, refund_amount = ?, refunded_at = NOW()
                WHERE id = ?
            ")->execute([$refundId, $p['amount'], $p['id']]);

            $pdo->prepare("
                UPDATE owner_payouts
                SET status = 'cancelled', notes = CONCAT(COALESCE(notes, ''), ' [Cancelled due to refund]')
                WHERE payment_id = ? AND status = 'pending'
            ")->execute([$p['id']]);

            flash_set('success', 'Payment refunded (' . htmlspecialchars($refundId) . ').');
        }
        redirect('payments.php?tab=transactions');
    }
}

// Summary stats
$summary = $pdo->query("SELECT
    COALESCE(SUM(CASE WHEN status='success' THEN amount ELSE 0 END), 0) as total_collected,
    COALESCE(SUM(CASE WHEN status='success' THEN commission_amount ELSE 0 END), 0) as total_commission,
    COUNT(CASE WHEN status='failed' THEN 1 END) as total_failed
    FROM payments
")->fetch();

$pendingPayoutTotal = (float)$pdo->query("SELECT COALESCE(SUM(net_amount), 0) FROM owner_payouts WHERE status='pending'")->fetchColumn();
$pendingPayoutCount = (int)$pdo->query("SELECT COUNT(*) FROM owner_payouts WHERE status='pending'")->fetchColumn();

// Tab data
$payments = [];
$payouts  = [];
$total_pages = 1;
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 20;
$offset = ($page - 1) * $per_page;

if ($tab === 'transactions') {
    $where = "WHERE 1=1";
    $params = [];

    if (!empty($_GET['status'])) {
        $where .= " AND p.status = ?";
        $params[] = $_GET['status'];
    }

    if (!empty($_GET['q'])) {
        $where .= " AND (p.gateway_payment_id LIKE ? OR p.gateway_order_id LIKE ? OR u.name LIKE ?)";
        $q = "%" . $_GET['q'] . "%";
        $params[] = $q; $params[] = $q; $params[] = $q;
    }

    $count_stmt = $pdo->prepare("SELECT COUNT(*) FROM payments p JOIN users u ON p.payer_id = u.id $where");
    $count_stmt->execute($params);
    $total = $count_stmt->fetchColumn();
    $total_pages = max(1, (int)ceil($total / $per_page));

    $stmt = $pdo->prepare("
        SELECT p.*, u.name as payer_name, u.email as payer_email, b.pg_id, b.owner_id, pg.title as pg_title
        FROM payments p
        JOIN users u ON p.payer_id = u.id
        JOIN bookings b ON p.booking_id = b.id
        JOIN pg_listings pg ON b.pg_id = pg.id
        $where
        ORDER BY p.created_at DESC
        LIMIT $offset, $per_page
    ");
    $stmt->execute($params);
    $payments = $stmt->fetchAll();
} else {
    $payoutStatus = $tab === 'pending_payouts' ? 'pending' : 'paid';
    $pStmt = $pdo->prepare("
        SELECT op.*, u.name as owner_name, u.email as owner_email, u.phone as owner_phone,
               p.gateway_payment_id, pg.title as pg_title
        FROM owner_payouts op
        JOIN users u ON op.owner_id = u.id
        JOIN payments p ON op.payment_id = p.id
        JOIN bookings b ON op.booking_id = b.id
        JOIN pg_listings pg ON b.pg_id = pg.id
        WHERE op.status = ?
        ORDER BY op.created_at DESC
    ");
    $pStmt->execute([$payoutStatus]);
    $payouts = $pStmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Payments & Payouts — MUJSTAYS Admin</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
<?php require_once '../components/navbar.php'; ?>
<div class="dashboard-layout">
    <?php require_once '../components/sidebar.php'; ?>

    <div class="main-content">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; flex-wrap:wrap; gap:12px;">
            <div>
                <h2 style="margin-bottom:4px">Payments & Owner Payouts</h2>
                <p style="color:var(--text-muted);margin:0">Platform revenue, commissions (<?= COMMISSION_RATE ?>%), and manual owner settlements.</p>
            </div>
            <div style="display:flex; gap:12px;">
                <div class="stat-card" style="padding:12px 20px; box-shadow:none; border:1px solid var(--border);">
                    <div><div class="stat-num" style="font-size:1.2rem; color:var(--success)">₹<?= number_format($summary['total_commission']) ?></div><div class="stat-label">Total Commission</div></div>
                </div>
                <div class="stat-card" style="padding:12px 20px; box-shadow:none; border:1px solid var(--border);">
                    <div><div class="stat-num" style="font-size:1.2rem; color:var(--warning)">₹<?= number_format($pendingPayoutTotal) ?></div><div class="stat-label">Pending Payouts (<?= $pendingPayoutCount ?>)</div></div>
                </div>
            </div>
        </div>

        <?php if (flash_has('success')): ?><div class="alert alert-success"><?= flash_get('success') ?></div><?php endif; ?>
        <?php if (flash_has('error')): ?><div class="alert alert-error"><?= flash_get('error') ?></div><?php endif; ?>

        <div class="tabs mb-24">
            <a href="?tab=transactions" class="tab-btn <?= $tab==='transactions'?'active':'' ?>">Transaction History</a>
            <a href="?tab=pending_payouts" class="tab-btn <?= $tab==='pending_payouts'?'active':'' ?>">Pending Owner Payouts (<?= $pendingPayoutCount ?>)</a>
            <a href="?tab=completed_payouts" class="tab-btn <?= $tab==='completed_payouts'?'active':'' ?>">Completed Payouts</a>
        </div>

        <?php if ($tab === 'transactions'): ?>
            <div class="card mb-24">
                <div class="card-body" style="padding:16px">
                    <form method="GET" style="display:flex; gap:12px; flex-wrap:wrap">
                        <input type="hidden" name="tab" value="transactions">
                        <input type="text" name="q" class="form-control" placeholder="Search ID or Payer name..." value="<?= htmlspecialchars($_GET['q'] ?? '') ?>" style="max-width:300px">
                        <select name="status" class="form-select" style="max-width:160px">
                            <option value="">All Statuses</option>
                            <option value="success" <?= ($_GET['status']??'') === 'success' ? 'selected':'' ?>>Success</option>
                            <option value="failed" <?= ($_GET['status']??'') === 'failed' ? 'selected':'' ?>>Failed</option>
                            <option value="initiated" <?= ($_GET['status']??'') === 'initiated' ? 'selected':'' ?>>Initiated</option>
                            <option value="refunded" <?= ($_GET['status']??'') === 'refunded' ? 'selected':'' ?>>Refunded</option>
                        </select>
                        <button type="submit" class="btn btn-primary">Filter</button>
                        <?php if(!empty($_GET['q']) || !empty($_GET['status'])): ?><a href="payments.php?tab=transactions" class="btn btn-secondary">Clear</a><?php endif; ?>
                    </form>
                </div>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Transaction ID</th>
                            <th>Payer</th>
                            <th>Property</th>
                            <th>Amount</th>
                            <th>Commission</th>
                            <th>Owner Share</th>
                            <th>Payment / Payout</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($payments)): ?>
                            <tr><td colspan="9" class="text-center py-24">No payment records found.</td></tr>
                        <?php else: foreach($payments as $p): ?>
                            <tr>
                                <td class="small"><?= date('d M, Y H:i', strtotime($p['created_at'])) ?></td>
                                <td style="font-family:monospace; font-size:12px">
                                    <div style="color:var(--primary); font-weight:700"><?= htmlspecialchars($p['gateway_payment_id'] ?: 'N/A') ?></div>
                                    <div style="font-size:10px; color:var(--text-muted)">Order: <?= htmlspecialchars($p['gateway_order_id']) ?></div>
                                </td>
                                <td>
                                    <div style="font-weight:600"><?= htmlspecialchars($p['payer_name']) ?></div>
                                    <div class="small text-muted"><?= htmlspecialchars($p['payer_email']) ?></div>
                                </td>
                                <td class="small fw-600"><?= htmlspecialchars(truncate($p['pg_title'], 35)) ?></td>
                                <td class="fw-700"><?= format_currency($p['amount']) ?></td>
                                <td class="fw-700 text-accent"><?= format_currency($p['commission_amount']) ?></td>
                                <td class="fw-700"><?= format_currency($p['owner_share'] ?? ($p['amount'] - $p['commission_amount'])) ?></td>
                                <td>
                                    <?= status_badge($p['status']) ?>
                                    <div class="small text-muted mt-4">Payout: <?= ucfirst($p['payout_status'] ?? 'pending') ?></div>
                                </td>
                                <td>
                                    <?php if ($p['status'] === 'success'): ?>
                                        <form method="POST" onsubmit="return confirm('Issue a refund for this payment?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="refund_payment">
                                            <input type="hidden" name="payment_id" value="<?= (int)$p['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline">Refund</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="small text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($total_pages > 1): ?>
            <div class="pagination mt-24">
                <?php for($i=1; $i<=$total_pages; $i++): ?>
                    <a href="?tab=transactions&page=<?= $i ?>&status=<?= urlencode($_GET['status']??'') ?>&q=<?= urlencode($_GET['q']??'') ?>" class="page-btn <?= $i==$page?'active':'' ?>"><?= $i ?></a>
                <?php endfor; ?>
            </div>
            <?php endif; ?>

        <?php elseif ($tab === 'pending_payouts'): ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Owner</th>
                            <th>Property & Payment</th>
                            <th>Gross</th>
                            <th>Commission</th>
                            <th>Net Payout</th>
                            <th>Record Settlement</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($payouts)): ?>
                            <tr><td colspan="6" class="text-center py-24">No pending owner payouts.</td></tr>
                        <?php else: foreach ($payouts as $op): ?>
                            <tr>
                                <td>
                                    <div style="font-weight:600"><?= htmlspecialchars($op['owner_name']) ?></div>
                                    <div class="small text-muted"><?= htmlspecialchars($op['owner_phone'] ?: $op['owner_email']) ?></div>
                                </td>
                                <td>
                                    <div class="small fw-600"><?= htmlspecialchars($op['pg_title']) ?></div>
                                    <div class="small text-muted" style="font-family:monospace"><?= htmlspecialchars($op['gateway_payment_id'] ?: '') ?></div>
                                </td>
                                <td><?= format_currency($op['gross_amount']) ?></td>
                                <td class="text-accent"><?= format_currency($op['commission_amount']) ?> (<?= $op['commission_rate'] ?>%)</td>
                                <td class="fw-700" style="color:var(--success)"><?= format_currency($op['net_amount']) ?></td>
                                <td>
                                    <form method="POST" style="display:flex; gap:6px; flex-wrap:wrap; align-items:center;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="record_payout">
                                        <input type="hidden" name="payout_id" value="<?= (int)$op['id'] ?>">
                                        <input type="text" name="transaction_ref" class="form-control" placeholder="UTR / Ref #" required style="width:130px; padding:6px 8px; font-size:12px;">
                                        <input type="date" name="payout_date" class="form-control" value="<?= date('Y-m-d') ?>" required style="width:130px; padding:6px 8px; font-size:12px;">
                                        <input type="text" name="notes" class="form-control" placeholder="Notes" style="width:120px; padding:6px 8px; font-size:12px;">
                                        <button type="submit" class="btn btn-sm btn-primary">Mark Paid</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>

        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Payout Date</th>
                            <th>Owner</th>
                            <th>Property</th>
                            <th>Net Paid</th>
                            <th>Transaction Ref</th>
                            <th>Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($payouts)): ?>
                            <tr><td colspan="6" class="text-center py-24">No completed payouts yet.</td></tr>
                        <?php else: foreach ($payouts as $op): ?>
                            <tr>
                                <td class="small"><?= htmlspecialchars($op['payout_date']) ?></td>
                                <td class="fw-600"><?= htmlspecialchars($op['owner_name']) ?></td>
                                <td class="small"><?= htmlspecialchars($op['pg_title']) ?></td>
                                <td class="fw-700" style="color:var(--success)"><?= format_currency($op['net_amount']) ?></td>
                                <td style="font-family:monospace; font-size:12px"><?= htmlspecialchars($op['transaction_ref']) ?></td>
                                <td class="small text-muted"><?= htmlspecialchars($op['notes'] ?: '—') ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php require_once '../components/footer.php'; ?>
</body>
</html>
