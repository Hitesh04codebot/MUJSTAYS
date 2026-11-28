<?php
// user/reviews.php — Student Reviews Management (View, Write, Edit, Delete)
session_start();
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/helpers.php';

require_auth('student');
$uid = current_user_id();
$error = ''; $success = '';

// Handle Actions: Submit New Review, Edit Review, Delete Review
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Invalid request token. Please refresh and try again.';
    } else {
        $action = $_POST['action'] ?? '';

        // --- SUBMIT NEW REVIEW ---
        if ($action === 'submit_review' || isset($_POST['submit_review'])) {
            $booking_id = (int)($_POST['booking_id'] ?? 0);
            $rating = (int)($_POST['rating'] ?? 0);
            $comment = sanitize($_POST['review_text'] ?? '');

            // Verify that this student has a confirmed or completed booking for this stay
            $check = $pdo->prepare("
                SELECT b.id, b.pg_id 
                FROM bookings b 
                WHERE b.id = ? AND b.student_id = ? AND b.status IN ('confirmed', 'completed')
            ");
            $check->execute([$booking_id, $uid]);
            $b_data = $check->fetch();

            if (!$b_data) {
                $error = 'You can only review PGs where you have stayed or have a confirmed booking.';
            } elseif ($rating < 1 || $rating > 5) {
                $error = 'Please provide a valid rating between 1 and 5 stars.';
            } elseif (empty($comment)) {
                $error = 'Please write a brief comment describing your experience.';
            } else {
                // Check if already reviewed
                $check2 = $pdo->prepare("SELECT id FROM reviews WHERE booking_id = ?");
                $check2->execute([$booking_id]);
                if ($check2->fetch()) {
                    $error = 'You have already reviewed this stay. You can edit your existing review below.';
                } else {
                    $pg_id = (int)$b_data['pg_id'];
                    $pdo->prepare("
                        INSERT INTO reviews (pg_id, student_id, booking_id, rating, review_text, is_approved, created_at) 
                        VALUES (?, ?, ?, ?, ?, 1, NOW())
                    ")->execute([$pg_id, $uid, $booking_id, $rating, $comment]);

                    recalculate_pg_rating($pdo, $pg_id);
                    $success = 'Thank you! Your review has been posted successfully.';
                }
            }
        }

        // --- EDIT REVIEW ---
        elseif ($action === 'edit_review') {
            $review_id = (int)($_POST['review_id'] ?? 0);
            $rating = (int)($_POST['rating'] ?? 0);
            $comment = sanitize($_POST['review_text'] ?? '');

            // Verify ownership
            $rev_check = $pdo->prepare("SELECT id, pg_id FROM reviews WHERE id = ? AND student_id = ?");
            $rev_check->execute([$review_id, $uid]);
            $rev_data = $rev_check->fetch();

            if (!$rev_data) {
                $error = 'Review not found or permission denied.';
            } elseif ($rating < 1 || $rating > 5) {
                $error = 'Please select a rating from 1 to 5 stars.';
            } elseif (empty($comment)) {
                $error = 'Review comment cannot be empty.';
            } else {
                $pdo->prepare("
                    UPDATE reviews 
                    SET rating = ?, review_text = ?, updated_at = NOW() 
                    WHERE id = ? AND student_id = ?
                ")->execute([$rating, $comment, $review_id, $uid]);

                recalculate_pg_rating($pdo, (int)$rev_data['pg_id']);
                $success = 'Your review has been updated successfully.';
            }
        }

        // --- DELETE REVIEW ---
        elseif ($action === 'delete_review') {
            $review_id = (int)($_POST['review_id'] ?? 0);

            // Verify ownership
            $rev_check = $pdo->prepare("SELECT id, pg_id FROM reviews WHERE id = ? AND student_id = ?");
            $rev_check->execute([$review_id, $uid]);
            $rev_data = $rev_check->fetch();

            if (!$rev_data) {
                $error = 'Review not found or permission denied.';
            } else {
                $pg_id = (int)$rev_data['pg_id'];
                $pdo->prepare("DELETE FROM reviews WHERE id = ? AND student_id = ?")->execute([$review_id, $uid]);

                recalculate_pg_rating($pdo, $pg_id);
                $success = 'Your review has been deleted.';
            }
        }
    }
}

// Fetch existing reviews by the student
$stmt = $pdo->prepare("
    SELECT r.*, p.title as pg_title, p.id as pg_id, u.name as student_name, u.profile_photo as student_photo
    FROM reviews r 
    JOIN pg_listings p ON r.pg_id = p.id 
    JOIN users u ON r.student_id = u.id
    WHERE r.student_id = ? 
    ORDER BY r.created_at DESC
");
$stmt->execute([$uid]);
$reviews = $stmt->fetchAll();

// Fetch eligible bookings that have NOT yet been reviewed
$elig_stmt = $pdo->prepare("
    SELECT b.id as booking_id, b.pg_id, b.move_in_date, b.duration_months, b.status, p.title as pg_title
    FROM bookings b
    JOIN pg_listings p ON b.pg_id = p.id
    LEFT JOIN reviews r ON r.booking_id = b.id
    WHERE b.student_id = ? 
      AND b.status IN ('confirmed', 'completed')
      AND r.id IS NULL
    ORDER BY b.created_at DESC
");
$elig_stmt->execute([$uid]);
$eligible_bookings = $elig_stmt->fetchAll();

$selected_booking_id = (int)($_GET['booking_id'] ?? 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>My Reviews — MUJSTAYS</title>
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
                <h2>My PG Reviews</h2>
                <p class="text-muted" style="font-size:14px;margin-top:4px">Share your authentic stay experiences to help fellow MUJ students.</p>
            </div>
            <?php if (!empty($eligible_bookings)): ?>
                <button class="btn btn-primary btn-sm" onclick="document.getElementById('write-review-card').scrollIntoView({behavior:'smooth'})">
                    <i class="fas fa-plus"></i> Write a Review
                </button>
            <?php endif; ?>
        </div>

        <?php if ($error): ?><div class="alert alert-error" style="margin-bottom:20px"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success" style="margin-bottom:20px"><?= htmlspecialchars($success) ?></div><?php endif; ?>

        <!-- Write Review Card (Only shown if student has booked/stayed PGs to review) -->
        <?php if (!empty($eligible_bookings)): ?>
            <div class="card mb-24" id="write-review-card" style="border-left:4px solid var(--accent)">
                <div class="card-header">
                    <h3><i class="fas fa-pen-alt" style="color:var(--accent)"></i> Write a Review for Your Stay</h3>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="submit_review">
                        
                        <div class="form-group mb-16">
                            <label class="form-label" style="font-weight:600">Select Stay / PG to Review</label>
                            <select name="booking_id" class="form-control" required style="max-width:500px">
                                <?php foreach ($eligible_bookings as $eb): ?>
                                    <option value="<?= $eb['booking_id'] ?>" <?= $selected_booking_id === (int)$eb['booking_id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($eb['pg_title']) ?> (Move-in: <?= date('d M Y', strtotime($eb['move_in_date'])) ?> · <?= ucfirst($eb['status']) ?> Stay)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted">Only PGs where you have stayed or have a confirmed booking are eligible.</small>
                        </div>

                        <div class="form-group mb-16">
                            <label class="form-label" style="font-weight:600">Rating</label>
                            <div class="stars-input" style="width:max-content">
                                <?php for($i=5; $i>=1; $i--): ?>
                                    <input type="radio" id="new_star_<?= $i ?>" name="rating" value="<?= $i ?>" required>
                                    <label for="new_star_<?= $i ?>" title="<?= $i ?> stars"><i class="fas fa-star"></i></label>
                                <?php endfor; ?>
                            </div>
                        </div>

                        <div class="form-group mb-16">
                            <label class="form-label" style="font-weight:600">Your Experience</label>
                            <textarea name="review_text" class="form-control" rows="3" placeholder="Tell other students about the cleanliness, food quality, Wi-Fi, electricity, warden, and owner behavior..." required></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-paper-plane"></i> Publish Review
                        </button>
                    </form>
                </div>
            </div>
        <?php else: ?>
            <div style="background:var(--bg2);padding:14px 20px;border-radius:10px;margin-bottom:24px;display:flex;align-items:center;gap:12px">
                <i class="fas fa-info-circle" style="color:var(--accent);font-size:20px"></i>
                <div style="font-size:13px;color:var(--text-muted)">
                    To prevent fake reviews, MUJSTAYS only allows reviews for PGs where you have a <strong>confirmed booking or completed stay</strong>. Once you book a stay, you can rate and review it here.
                </div>
            </div>
        <?php endif; ?>

        <!-- Student's Existing Reviews -->
        <h3 style="margin-bottom:16px">Your Reviews (<?= count($reviews) ?>)</h3>

        <?php if (empty($reviews)): ?>
            <div class="card">
                <div class="empty-state" style="padding:48px 20px">
                    <i class="fas fa-star" style="font-size:36px;color:var(--accent);margin-bottom:12px"></i>
                    <h3>No Reviews Yet</h3>
                    <p class="text-muted">You haven't written any reviews yet. Book a stay and share your feedback!</p>
                </div>
            </div>
        <?php else: foreach($reviews as $r): ?>
            <div class="card mb-20" id="review-card-<?= $r['id'] ?>">
                <div class="card-body">
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:10px;margin-bottom:12px">
                        <div>
                            <div style="display:flex;align-items:center;gap:10px">
                                <?php if (!empty($r['student_photo'])): ?>
                                    <img src="<?= get_asset_url($r['student_photo']) ?>" alt="Avatar" style="width:36px;height:36px;border-radius:50%;object-fit:cover">
                                <?php else: ?>
                                    <div style="width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--accent));color:#fff;display:grid;place-items:center;font-weight:700">
                                        <?= strtoupper(substr($r['student_name'], 0, 1)) ?>
                                    </div>
                                <?php endif; ?>
                                <div>
                                    <a href="<?= BASE_URL ?>/pg-detail.php?id=<?= $r['pg_id'] ?>" style="font-weight:700;font-size:16px;color:var(--primary)">
                                        <?= htmlspecialchars($r['pg_title']) ?>
                                    </a>
                                    <div style="font-size:12px;color:var(--text-muted)">
                                        Posted on <?= date('d M Y', strtotime($r['created_at'])) ?>
                                        <?php if (!empty($r['updated_at'])): ?> · <em>Edited</em><?php endif; ?>
                                        <span class="badge badge-success" style="font-size:10px;margin-left:6px"><i class="fas fa-check-circle"></i> Verified Stay</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Edit & Delete Buttons -->
                        <div style="display:flex;gap:8px">
                            <button class="btn btn-outline btn-xs" onclick="openEditReview(<?= $r['id'] ?>)">
                                <i class="fas fa-edit"></i> Edit
                            </button>
                            <form method="POST" onsubmit="return confirm('Are you sure you want to delete this review?')" style="display:inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete_review">
                                <input type="hidden" name="review_id" value="<?= $r['id'] ?>">
                                <button type="submit" class="btn btn-ghost btn-xs text-danger" title="Delete Review">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Stars -->
                    <div class="stars mb-10" style="font-size:15px">
                        <?php for($i=1;$i<=5;$i++) echo '<i class="' . ($i <= $r['rating'] ? 'fas' : 'far') . ' fa-star"></i>'; ?>
                    </div>

                    <!-- Review Text Display -->
                    <div id="review-display-<?= $r['id'] ?>">
                        <p style="font-size:14px;color:var(--text);line-height:1.7;margin-bottom:0"><?= nl2br(htmlspecialchars($r['review_text'])) ?></p>
                    </div>

                    <!-- Edit Review Form (Hidden by default) -->
                    <div id="review-edit-<?= $r['id'] ?>" style="display:none;margin-top:14px;padding:16px;background:var(--bg2);border-radius:8px">
                        <form method="POST">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="edit_review">
                            <input type="hidden" name="review_id" value="<?= $r['id'] ?>">

                            <div class="form-group mb-12">
                                <label class="form-label" style="font-weight:600;font-size:13px">Update Rating</label>
                                <div class="stars-input" style="width:max-content">
                                    <?php for($i=5; $i>=1; $i--): ?>
                                        <input type="radio" id="edit_star_<?= $r['id'] ?>_<?= $i ?>" name="rating" value="<?= $i ?>" <?= $r['rating'] == $i ? 'checked' : '' ?> required>
                                        <label for="edit_star_<?= $r['id'] ?>_<?= $i ?>"><i class="fas fa-star"></i></label>
                                    <?php endfor; ?>
                                </div>
                            </div>

                            <div class="form-group mb-12">
                                <label class="form-label" style="font-weight:600;font-size:13px">Update Review</label>
                                <textarea name="review_text" class="form-control" rows="3" required><?= htmlspecialchars($r['review_text']) ?></textarea>
                            </div>

                            <div style="display:flex;gap:8px">
                                <button type="submit" class="btn btn-primary btn-sm">Save Changes</button>
                                <button type="button" class="btn btn-ghost btn-sm" onclick="closeEditReview(<?= $r['id'] ?>)">Cancel</button>
                            </div>
                        </form>
                    </div>

                    <!-- Review Discussion Thread (Nested Replies & Upvotes) -->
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
function openEditReview(id) {
    document.getElementById('review-display-' + id).style.display = 'none';
    document.getElementById('review-edit-' + id).style.display = 'block';
}
function closeEditReview(id) {
    document.getElementById('review-display-' + id).style.display = 'block';
    document.getElementById('review-edit-' + id).style.display = 'none';
}
</script>
</body>
</html>
