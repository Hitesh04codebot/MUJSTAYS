<?php
// admin/reviews.php — Admin Reviews Management (Full Oversight: Who Reviewed Whom, Delete, Handle Appeals)
session_start();
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/helpers.php';

require_auth('admin');
$error = ''; $success = '';

// Handle Admin Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Invalid security token. Please refresh.';
    } else {
        $id = (int)($_POST['id'] ?? 0);
        $action = $_POST['action'] ?? '';

        // Fetch review to know which PG it belongs to (for recalculating rating)
        $chk = $pdo->prepare("SELECT pg_id FROM reviews WHERE id = ?");
        $chk->execute([$id]);
        $rev = $chk->fetch();

        if ($rev) {
            $pg_id = (int)$rev['pg_id'];

            if ($action === 'delete') {
                $pdo->prepare("DELETE FROM reviews WHERE id = ?")->execute([$id]);
                recalculate_pg_rating($pdo, $pg_id);
                $success = 'Review has been permanently deleted, and the PG rating has been updated.';
            } elseif ($action === 'dismiss_appeal') {
                $pdo->prepare("UPDATE reviews SET appeal_status = 'dismissed' WHERE id = ?")->execute([$id]);
                $success = 'Appeal has been dismissed. The review will remain published.';
            } elseif ($action === 'toggle_visibility') {
                $pdo->prepare("UPDATE reviews SET is_approved = NOT is_approved WHERE id = ?")->execute([$id]);
                recalculate_pg_rating($pdo, $pg_id);
                $success = 'Review visibility status updated.';
            } elseif ($action === 'toggle_pin') {
                $pdo->prepare("UPDATE reviews SET is_pinned = NOT is_pinned WHERE id = ?")->execute([$id]);
                $success = 'Pin status updated.';
            }
        } else {
            $error = 'Review not found.';
        }
    }
}

// Fetch all reviews with comprehensive "who reviewed whom" data:
// Student (reviewer), PG, and Owner (reviewed)
$stmt = $pdo->query("
    SELECT r.*, 
           p.id as pg_id, p.title as pg_title, p.address as pg_address,
           u_student.name as student_name, u_student.email as student_email, u_student.phone as student_phone, u_student.profile_photo as student_photo,
           u_owner.name as owner_name, u_owner.email as owner_email, u_owner.phone as owner_phone,
           b.id as booking_id, b.move_in_date, b.status as booking_status,
           (SELECT COUNT(*) FROM review_replies WHERE review_id = r.id) as reply_count
    FROM reviews r 
    JOIN pg_listings p ON r.pg_id = p.id 
    JOIN users u_student ON r.student_id = u_student.id 
    JOIN users u_owner ON p.owner_id = u_owner.id
    LEFT JOIN bookings b ON r.booking_id = b.id
    ORDER BY (r.appeal_status = 'pending') DESC, r.created_at DESC
");
$reviews = $stmt->fetchAll();

$pending_appeals_count = 0;
foreach ($reviews as $rev) {
    if ($rev['appeal_status'] === 'pending') $pending_appeals_count++;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>All Reviews & Moderation — Admin Panel</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
<?php require_once __DIR__ . '/../components/navbar.php'; ?>
<div class="dashboard-layout">
    <?php require_once __DIR__ . '/../components/sidebar.php'; ?>
    <div class="main-content">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:24px">
            <div>
                <h2>Platform Reviews & Disputes</h2>
                <p class="text-muted" style="font-size:14px;margin-top:4px">Audit who reviewed whom, moderate flagged content, and resolve owner appeals.</p>
            </div>
            <?php if ($pending_appeals_count > 0): ?>
                <span class="badge badge-danger" style="font-size:13px;padding:6px 14px">
                    <i class="fas fa-exclamation-circle"></i> <?= $pending_appeals_count ?> Pending Owner Appeal<?= $pending_appeals_count > 1 ? 's' : '' ?>
                </span>
            <?php endif; ?>
        </div>

        <?php if ($error): ?><div class="alert alert-error" style="margin-bottom:20px"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success" style="margin-bottom:20px"><?= htmlspecialchars($success) ?></div><?php endif; ?>

        <?php if (empty($reviews)): ?>
            <div class="card">
                <div class="empty-state" style="padding:48px 20px">
                    <i class="fas fa-star" style="font-size:36px;color:var(--accent);margin-bottom:12px"></i>
                    <h3>No Reviews on Platform</h3>
                    <p class="text-muted">No resident reviews have been submitted yet.</p>
                </div>
            </div>
        <?php else: foreach($reviews as $r): 
            $is_appealed = ($r['appeal_status'] === 'pending');
            $card_border = $is_appealed ? 'border-left: 5px solid var(--danger);' : '';
        ?>
            <div class="card mb-20" style="<?= $card_border ?>">
                <div class="card-body">
                    <!-- Pending Appeal Banner -->
                    <?php if ($is_appealed): ?>
                        <div style="background:#FEF2F2;border:1px solid #FCA5A5;border-radius:8px;padding:12px 16px;margin-bottom:16px">
                            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px">
                                <div>
                                    <strong style="color:var(--danger);font-size:14px">
                                        <i class="fas fa-exclamation-triangle"></i> Owner Appealed as Fake / Misleading
                                    </strong>
                                    <div style="font-size:13px;color:#7F1D1D;margin-top:4px">
                                        <strong>Owner's statement:</strong> "<?= htmlspecialchars($r['appeal_reason'] ?? 'No reason given') ?>"
                                    </div>
                                    <div style="font-size:11px;color:#991B1B;margin-top:2px">
                                        Submitted on: <?= date('d M Y, h:i A', strtotime($r['appeal_created_at'] ?? 'now')) ?>
                                    </div>
                                </div>
                                <div style="display:flex;gap:8px">
                                    <!-- Action to delete the review / uphold appeal -->
                                    <form method="POST" onsubmit="return confirm('Uphold appeal and permanently DELETE this review?')" style="display:inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= $r['id'] ?>">
                                        <button name="action" value="delete" class="btn btn-danger btn-xs">
                                            <i class="fas fa-trash"></i> Delete Review
                                        </button>
                                    </form>
                                    <!-- Action to dismiss appeal -->
                                    <form method="POST" onsubmit="return confirm('Dismiss owner appeal and keep this review?')" style="display:inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= $r['id'] ?>">
                                        <button name="action" value="dismiss_appeal" class="btn btn-outline btn-xs">
                                            <i class="fas fa-check"></i> Dismiss Appeal
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Audit Header: WHO REVIEWED WHOM -->
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px;padding-bottom:14px;border-bottom:1px solid var(--border)">
                        <!-- Reviewer Info (Student) -->
                        <div>
                            <div style="font-size:11px;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:.5px;margin-bottom:6px">
                                <i class="fas fa-graduation-cap" style="margin-right:6px"></i>Reviewer (Student)
                            </div>
                            <div style="display:flex;align-items:center;gap:10px">
                                <?php if (!empty($r['student_photo'])): ?>
                                    <img src="<?= get_asset_url($r['student_photo']) ?>" alt="Student" style="width:36px;height:36px;border-radius:50%;object-fit:cover">
                                <?php else: ?>
                                    <div style="width:36px;height:36px;border-radius:50%;background:var(--primary);color:#fff;display:grid;place-items:center;font-weight:600">
                                        <?= strtoupper(substr($r['student_name'], 0, 1)) ?>
                                    </div>
                                <?php endif; ?>
                                <div>
                                    <div style="font-weight:700;font-size:14px;color:var(--text)">
                                        <?= htmlspecialchars($r['student_name']) ?>
                                    </div>
                                    <div style="font-size:12px;color:var(--text-muted)">
                                        <?= htmlspecialchars($r['student_email']) ?>
                                        <?php if (!empty($r['student_phone'])): ?> · <?= htmlspecialchars($r['student_phone']) ?><?php endif; ?>
                                    </div>
                                    <?php if (!empty($r['booking_id'])): ?>
                                        <div style="font-size:11px;color:var(--success);margin-top:2px">
                                            <i class="fas fa-check-circle"></i> Booking #<?= $r['booking_id'] ?> (<?= ucfirst($r['booking_status'] ?? 'Stayed') ?>)
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Target Info (PG & Owner) -->
                        <div>
                            <div style="font-size:11px;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:.5px;margin-bottom:6px">
                                <i class="fas fa-building" style="margin-right:6px"></i>Reviewed Property & Owner
                            </div>
                            <div>
                                <a href="<?= BASE_URL ?>/pg-detail.php?id=<?= $r['pg_id'] ?>" target="_blank" style="font-weight:700;font-size:14px;color:var(--primary)">
                                    <?= htmlspecialchars($r['pg_title']) ?> <i class="fas fa-external-link-alt" style="font-size:11px"></i>
                                </a>
                                <div style="font-size:12px;color:var(--text-muted)">
                                    <strong>Owner:</strong> <?= htmlspecialchars($r['owner_name']) ?> (<?= htmlspecialchars($r['owner_email']) ?>)
                                </div>
                                <div style="font-size:11px;color:var(--text-muted)">
                                    <?= htmlspecialchars($r['pg_address']) ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Review Content & Rating -->
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;margin-bottom:12px">
                        <div>
                            <div style="display:flex;align-items:center;gap:10px;margin-bottom:6px">
                                <div class="stars" style="font-size:16px">
                                    <?php for($i=1;$i<=5;$i++) echo '<i class="' . ($i <= $r['rating'] ? 'fas' : 'far') . ' fa-star"></i>'; ?>
                                </div>
                                <span style="font-weight:700;color:var(--primary);font-size:14px"><?= $r['rating'] ?>.0 / 5.0</span>
                                <span style="font-size:12px;color:var(--text-muted)">
                                    Posted <?= date('d M Y, h:i A', strtotime($r['created_at'])) ?>
                                    <?php if (!empty($r['updated_at'])): ?> · <em>Edited</em><?php endif; ?>
                                </span>
                            </div>
                            <p style="font-size:14px;color:var(--text);line-height:1.7;margin-bottom:0"><?= nl2br(htmlspecialchars($r['review_text'])) ?></p>
                        </div>

                        <!-- Status badges & Admin Controls -->
                        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
                            <?php if ($r['is_approved']): ?>
                                <span class="badge badge-success" style="font-size:11px">Visible</span>
                            <?php else: ?>
                                <span class="badge badge-warning" style="font-size:11px">Hidden</span>
                            <?php endif; ?>

                            <?php if ($r['is_pinned']): ?>
                                <span class="badge badge-primary" style="font-size:11px"><i class="fas fa-thumbtack"></i> Pinned</span>
                            <?php endif; ?>

                            <!-- Actions Form -->
                            <form method="POST" style="display:flex;gap:6px">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= $r['id'] ?>">

                                <button name="action" value="toggle_pin" class="btn btn-ghost btn-xs" title="<?= $r['is_pinned'] ? 'Unpin from Top' : 'Pin to Top' ?>">
                                    <i class="fas fa-thumbtack" style="<?= $r['is_pinned'] ? 'color:var(--primary)' : '' ?>"></i>
                                </button>

                                <button name="action" value="toggle_visibility" class="btn btn-ghost btn-xs" title="<?= $r['is_approved'] ? 'Hide from Public' : 'Make Publicly Visible' ?>">
                                    <i class="<?= $r['is_approved'] ? 'fas fa-eye-slash' : 'fas fa-eye' ?>"></i>
                                </button>

                                <button name="action" value="delete" class="btn btn-ghost btn-xs text-danger" onclick="return confirm('Permanently delete this review and all replies?')" title="Delete Review">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Review Discussion Thread (Admin can see all replies and participate) -->
                    <?php 
                        $thread_review_id = (int)$r['id']; 
                        require __DIR__ . '/../components/review-thread.php'; 
                    ?>
                </div>
            </div>
        <?php endforeach; endif; ?>
    </div>
</div>
<?php require_once __DIR__ . '/../components/footer.php'; ?>
</body>
</html>
