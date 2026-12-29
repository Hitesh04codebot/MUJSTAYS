<?php
// complaints.php — Submit & Track Complaints (Students & Owners)
session_start();
require_once 'config/config.php';
require_once 'includes/db.php';
require_once 'includes/auth_check.php';
require_once 'includes/helpers.php';

require_auth();

$userId = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        flash_set('error', 'Invalid security token, please try again.');
    } else {
        $type = sanitize($_POST['type'] ?? 'other');
        $pgId = !empty($_POST['pg_id']) ? (int)$_POST['pg_id'] : null;
        $description = sanitize($_POST['description'] ?? '');

        if (!$description) {
            flash_set('error', 'Please describe your complaint.');
        } else {
            $reportedUserId = null;
            if ($pgId) {
                $pgStmt = $pdo->prepare('SELECT owner_id FROM pg_listings WHERE id = ?');
                $pgStmt->execute([$pgId]);
                $pgRow = $pgStmt->fetch();
                if ($pgRow) {
                    $reportedUserId = (int)$pgRow['owner_id'];
                }
            }

            $stmt = $pdo->prepare(
                'INSERT INTO complaints (reporter_id, reported_user_id, pg_id, type, description, status) VALUES (?, ?, ?, ?, ?, "open")'
            );
            $stmt->execute([$userId, $reportedUserId, $pgId, $type, $description]);
            flash_set('success', 'Your complaint has been submitted. Our team will review it shortly.');
        }
    }
    redirect('complaints.php');
}

// Fetch properties for optional dropdown
$pgList = $pdo->query('SELECT id, title FROM pg_listings ORDER BY title ASC')->fetchAll();

// Fetch user's own complaints
$myStmt = $pdo->prepare("
    SELECT c.*, pg.title as pg_title
    FROM complaints c
    LEFT JOIN pg_listings pg ON c.pg_id = pg.id
    WHERE c.reporter_id = ?
    ORDER BY c.created_at DESC
");
$myStmt->execute([$userId]);
$myComplaints = $myStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>My Complaints — MUJSTAYS</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
<?php require_once 'components/navbar.php'; ?>
<div class="dashboard-layout">
    <?php require_once 'components/sidebar.php'; ?>

    <div class="main-content">
        <h2 class="mb-24">Submit & Track Complaints</h2>

        <?php if (flash_has('success')): ?><div class="alert alert-success"><?= flash_get('success') ?></div><?php endif; ?>
        <?php if (flash_has('error')): ?><div class="alert alert-error"><?= flash_get('error') ?></div><?php endif; ?>

        <div class="card mb-24">
            <div class="card-header">
                <h3 style="margin:0;">File a New Complaint</h3>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <?= csrf_field() ?>
                    <div class="form-row-2 mb-16">
                        <div class="form-group mb-0">
                            <label class="form-label">Complaint Type <span class="req">*</span></label>
                            <select name="type" class="form-control" required>
                                <option value="maintenance">Maintenance / Room Issue</option>
                                <option value="payment">Payment / Refund</option>
                                <option value="behavior">Behavior / Dispute</option>
                                <option value="listing">Misleading Listing</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div class="form-group mb-0">
                            <label class="form-label">Related Property (Optional)</label>
                            <select name="pg_id" class="form-control">
                                <option value="">-- General / Not Property Specific --</option>
                                <?php foreach ($pgList as $pg): ?>
                                    <option value="<?= (int)$pg['id'] ?>"><?= htmlspecialchars($pg['title']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-group mb-16">
                        <label class="form-label">Description <span class="req">*</span></label>
                        <textarea name="description" class="form-control" rows="4" required placeholder="Describe the issue in detail..."></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary">Submit Complaint <i class="fas fa-paper-plane" style="margin-left:6px;"></i></button>
                </form>
            </div>
        </div>

        <h3 class="mb-16">My Submitted Complaints</h3>
        <?php if (empty($myComplaints)): ?>
            <div class="empty-state">
                <i class="fas fa-clipboard-check"></i>
                <h3>No Complaints Yet</h3>
                <p>You haven't submitted any complaints.</p>
            </div>
        <?php else: foreach ($myComplaints as $c): ?>
            <div class="card mb-16">
                <div class="card-header" style="display:flex; justify-content:space-between; align-items:center;">
                    <div>
                        <span class="badge badge-primary mr-8"><?= ucfirst(htmlspecialchars($c['type'] ?: 'Issue')) ?></span>
                        <strong>#<?= (int)$c['id'] ?></strong>
                        <?php if ($c['pg_title']): ?>
                            <span class="text-muted small"> · <?= htmlspecialchars($c['pg_title']) ?></span>
                        <?php endif; ?>
                    </div>
                    <div>
                        <span class="badge"><?= strtoupper(str_replace('_', ' ', htmlspecialchars($c['status']))) ?></span>
                        <span class="small text-muted" style="margin-left:8px;"><?= time_ago($c['created_at']) ?></span>
                    </div>
                </div>
                <div class="card-body">
                    <p style="margin-bottom:8px;"><?= htmlspecialchars($c['description']) ?></p>
                    <?php if (!empty($c['admin_note'])): ?>
                        <div class="alert alert-info" style="margin-top:12px; margin-bottom:0;">
                            <strong>Admin Note:</strong> <?= htmlspecialchars($c['admin_note']) ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; endif; ?>
    </div>
</div>
<?php require_once 'components/footer.php'; ?>
</body>
</html>
