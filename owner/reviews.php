<?php
// owner/reviews.php — Owner Reviews Management (View Reviews, Raise Appeals, Reply to Reviews)
session_start();
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/helpers.php';

require_auth('owner');
$uid = current_user_id();
$error = ''; $success = '';

// Handle Appeal Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Invalid request token. Please refresh and try again.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'raise_appeal') {
            $review_id = (int)($_POST['review_id'] ?? 0);
            $reason = sanitize($_POST['appeal_reason'] ?? '');

            // Verify that this review is for one of the owner's listings
            $check = $pdo->prepare("
                SELECT r.id 
                FROM reviews r 
                JOIN pg_listings p ON r.pg_id = p.id 
                WHERE r.id = ? AND p.owner_id = ?
            ");
            $check->execute([$review_id, $uid]);
            if (!$check->fetch()) {
                $error = 'Permission denied. You can only appeal reviews for your own listings.';
            } elseif (empty($reason)) {
                $error = 'Please explain why you believe this review is fake or misleading.';
            } else {
                $stmt = $pdo->prepare("
                    UPDATE reviews 
                    SET appeal_status = 'pending', appeal_reason = ?, appeal_created_at = NOW() 
                    WHERE id = ?
                ");
                $stmt->execute([$reason, $review_id]);
                $success = 'Appeal submitted to admin for investigation. The admin team will review this listing.';
            }
        }
    }
}

// Fetch all reviews for this owner's listings
$stmt = $pdo->prepare("
    SELECT r.*, p.title as pg_title, u.name as student_name, u.email as student_email, u.profile_photo as student_photo
    FROM reviews r 
    JOIN pg_listings p ON r.pg_id = p.id 
    JOIN users u ON r.student_id = u.id
    WHERE p.owner_id = ? 
    ORDER BY r.created_at DESC
");
$stmt->execute([$uid]);
$reviews = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Guest Reviews — Owner Panel</title>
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
                <h2>Guest Reviews & Feedback</h2>
                <p class="text-muted" style="font-size:14px;margin-top:4px">Monitor ratings from verified residents, engage in replies, or appeal misleading reviews.</p>
            </div>
        </div>

        <?php if ($error): ?><div class="alert alert-error" style="margin-bottom:20px"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success" style="margin-bottom:20px"><?= htmlspecialchars($success) ?></div><?php endif; ?>

        <?php if (empty($reviews)): ?>
            <div class="card">
                <div class="empty-state" style="padding:48px 20px">
                    <i class="fas fa-star" style="font-size:36px;color:var(--accent);margin-bottom:12px"></i>
                    <h3>No Reviews Yet</h3>
                    <p class="text-muted">Reviews from verified students who have booked your PG will appear here.</p>
                </div>
            </div>
        <?php else: foreach($reviews as $r): ?>
            <div class="card mb-20" id="owner-review-<?= $r['id'] ?>">
                <div class="card-body">
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;margin-bottom:12px">
                        <div style="display:flex;align-items:center;gap:12px">
                            <?php if (!empty($r['student_photo'])): ?>
                                <img src="<?= get_asset_url($r['student_photo']) ?>" alt="Avatar" style="width:40px;height:40px;border-radius:50%;object-fit:cover">
                            <?php else: ?>
                                <div style="width:40px;height:40px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--accent));color:#fff;display:grid;place-items:center;font-weight:700">
                                    <?= strtoupper(substr($r['student_name'], 0, 1)) ?>
                                </div>
                            <?php endif; ?>
                            <div>
                                <div style="font-weight:700;font-size:15px;color:var(--text)">
                                    <?= htmlspecialchars($r['student_name']) ?>
                                    <span class="badge badge-success" style="font-size:10px;margin-left:6px"><i class="fas fa-check-circle"></i> Verified Stay</span>
                                </div>
                                <div class="text-muted" style="font-size:12px">
                                    Reviewed <a href="<?= BASE_URL ?>/pg-detail.php?id=<?= $r['pg_id'] ?>" style="color:var(--primary);font-weight:600"><?= htmlspecialchars($r['pg_title']) ?></a>
                                    · <?= date('d M Y', strtotime($r['created_at'])) ?>
                                </div>
                            </div>
                        </div>

                        <!-- Rating & Appeal Info -->
                        <div style="text-align:right">
                            <div class="stars mb-4" style="font-size:15px">
                                <?php for($i=1;$i<=5;$i++) echo '<i class="' . ($i <= $r['rating'] ? 'fas' : 'far') . ' fa-star"></i>'; ?>
                            </div>

                            <!-- Appeal status badge or trigger button -->
                            <?php if ($r['appeal_status'] === 'pending'): ?>
                                <span class="badge badge-warning" style="font-size:11px"><i class="fas fa-hourglass-half"></i> Appeal Pending Admin Review</span>
                            <?php elseif ($r['appeal_status'] === 'dismissed'): ?>
                                <span class="badge badge-secondary" style="font-size:11px" title="Admin reviewed and retained this review">Appeal Dismissed</span>
                            <?php else: ?>
                                <button type="button" class="btn btn-outline-danger btn-xs" onclick="openAppealForm(<?= $r['id'] ?>)" style="font-size:11px">
                                    <i class="fas fa-flag"></i> Appeal Fake/Misleading
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Review Text -->
                    <p style="font-size:14px;color:var(--text);line-height:1.7;margin-bottom:8px">
                        <?= nl2br(htmlspecialchars($r['review_text'])) ?>
                    </p>

                    <!-- If Appeal is Active, display the appeal explanation -->
                    <?php if (!empty($r['appeal_reason'])): ?>
                        <div style="margin-top:10px;padding:10px 14px;background:#FFFBEB;border:1px solid #FCD34D;border-radius:8px;font-size:12px;color:#92400E">
                            <strong><i class="fas fa-exclamation-triangle"></i> Your Appeal to Admin:</strong>
                            <?= htmlspecialchars($r['appeal_reason']) ?>
                            <div style="font-size:11px;color:#B45309;margin-top:2px">Status: <?= ucfirst($r['appeal_status']) ?></div>
                        </div>
                    <?php endif; ?>

                    <!-- Appeal Form (Hidden by default) -->
                    <div id="appeal-form-<?= $r['id'] ?>" style="display:none;margin-top:14px;padding:16px;background:var(--bg2);border-radius:8px;border-left:4px solid var(--danger)">
                        <form method="POST">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="raise_appeal">
                            <input type="hidden" name="review_id" value="<?= $r['id'] ?>">
                            <div class="form-group mb-12">
                                <label class="form-label" style="font-weight:600;font-size:13px;color:var(--danger)">
                                    Why do you believe this review is fake, abusive, or misleading?
                                </label>
                                <textarea name="appeal_reason" class="form-control" rows="3" placeholder="Provide details (e.g. resident was evicted, review contains false claims, never resided in this room)..." required></textarea>
                            </div>
                            <div style="display:flex;gap:8px">
                                <button type="submit" class="btn btn-danger btn-sm">Submit Appeal to Admin</button>
                                <button type="button" class="btn btn-ghost btn-sm" onclick="closeAppealForm(<?= $r['id'] ?>)">Cancel</button>
                            </div>
                        </form>
                    </div>

                    <!-- Review Discussion Thread (Owner and students can reply, upvote, downvote) -->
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
<script>
function openAppealForm(id) {
    document.getElementById('appeal-form-' + id).style.display = 'block';
}
function closeAppealForm(id) {
    document.getElementById('appeal-form-' + id).style.display = 'none';
}
</script>
</body>
</html>
