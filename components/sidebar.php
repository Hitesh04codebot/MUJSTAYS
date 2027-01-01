<?php
// components/sidebar.php — Universal Sidebar for Admin, Owner, and Student
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/helpers.php';

$role = $_SESSION['role'] ?? '';
$user_name = $_SESSION['name'] ?? 'User';
$current_page = basename($_SERVER['PHP_SELF']);

// Fetch some stats for badges (Admin only)
$pending_listings = 0;
$open_complaints = 0;
$pending_kyc = 0;
$unread_notifs = 0;

$pdo_side = get_db();
if ($role === 'admin') {
    $pending_listings = (int)$pdo_side->query("SELECT COUNT(*) FROM pg_listings WHERE status='pending' AND is_deleted=0")->fetchColumn();
    $open_complaints = (int)$pdo_side->query("SELECT COUNT(*) FROM complaints WHERE status='open'")->fetchColumn();
}

$unread_notifs = unread_notification_count($pdo_side, (int)($_SESSION['user_id'] ?? 0));
?>
<div class="sidebar">
    <div class="sidebar-logo">
        <?php if ($role === 'admin'): ?>
            <h3><i class="fas fa-shield-alt" style="margin-right:8px;font-size:15px"></i>Admin Panel</h3><p>MUJSTAYS Operations</p>
        <?php elseif ($role === 'owner'): ?>
            <h3><i class="fas fa-building" style="margin-right:8px;font-size:15px"></i>Owner Panel</h3><p><?= htmlspecialchars($user_name) ?></p>
        <?php else: ?>
            <h3><i class="fas fa-graduation-cap" style="margin-right:8px;font-size:15px"></i>Student Hub</h3><p><?= htmlspecialchars($user_name) ?></p>
        <?php endif; ?>
    </div>

    <nav class="sidebar-menu">
        <?php if ($role === 'admin'): ?>
            <!-- ADMIN SIDEBAR -->
            <div class="sidebar-section">Overview</div>
            <a href="dashboard.php" class="sidebar-link <?= $current_page == 'dashboard.php' ? 'active' : '' ?>">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>

            <div class="sidebar-section">Moderation</div>
            <a href="listings.php" class="sidebar-link <?= $current_page == 'listings.php' ? 'active' : '' ?>">
                <i class="fas fa-home"></i> Listings
                <?php if ($pending_listings > 0): ?><span class="badge badge-warning" style="font-size:10px;margin-left:auto"><?= $pending_listings ?></span><?php endif; ?>
            </a>
            <a href="users.php" class="sidebar-link <?= $current_page == 'users.php' ? 'active' : '' ?>">
                <i class="fas fa-users"></i> Users
            </a>
            <a href="complaints.php" class="sidebar-link <?= $current_page == 'complaints.php' ? 'active' : '' ?>">
                <i class="fas fa-flag"></i> Complaints
                <?php if ($open_complaints > 0): ?><span class="badge badge-danger" style="font-size:10px;margin-left:auto"><?= $open_complaints ?></span><?php endif; ?>
            </a>
            <a href="reviews.php" class="sidebar-link <?= $current_page == 'reviews.php' ? 'active' : '' ?>">
                <i class="fas fa-star"></i> Reviews
            </a>

            <div class="sidebar-section">Finance</div>
            <a href="bookings.php" class="sidebar-link <?= $current_page == 'bookings.php' ? 'active' : '' ?>">
                <i class="fas fa-calendar-check"></i> All Bookings
            </a>
            <a href="payments.php" class="sidebar-link <?= $current_page == 'payments.php' ? 'active' : '' ?>">
                <i class="fas fa-money-bill-wave"></i> Payments
            </a>

            <div class="sidebar-section">Communication</div>
            <a href="notifications.php" class="sidebar-link <?= $current_page == 'notifications.php' ? 'active' : '' ?>">
                <i class="fas fa-bell"></i> Notifications
            </a>

        <?php elseif ($role === 'owner'): ?>
            <!-- OWNER SIDEBAR -->
            <div class="sidebar-section">Business</div>
            <a href="<?= BASE_URL ?>/owner/dashboard.php" class="sidebar-link <?= $current_page == 'dashboard.php' ? 'active' : '' ?>">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            <a href="<?= BASE_URL ?>/owner/listings.php" class="sidebar-link <?= $current_page == 'listings.php' ? 'active' : '' ?>">
                <i class="fas fa-home"></i> My Listings
            </a>
            <a href="<?= BASE_URL ?>/owner/add-listing.php" class="sidebar-link <?= $current_page == 'add-listing.php' ? 'active' : '' ?>">
                <i class="fas fa-plus-circle"></i> Add Listing
            </a>

            <div class="sidebar-section">Operations</div>
            <a href="<?= BASE_URL ?>/owner/bookings.php" class="sidebar-link <?= $current_page == 'bookings.php' ? 'active' : '' ?>">
                <i class="fas fa-calendar-check"></i> Bookings
            </a>
            <a href="<?= BASE_URL ?>/owner/payments.php" class="sidebar-link <?= $current_page == 'payments.php' ? 'active' : '' ?>">
                <i class="fas fa-money-bill-wave"></i> Payments
            </a>

            <div class="sidebar-section">Engagement</div>
            <a href="<?= BASE_URL ?>/owner/reviews.php" class="sidebar-link <?= $current_page == 'reviews.php' ? 'active' : '' ?>">
                <i class="fas fa-star"></i> Reviews
            </a>
            <a href="<?= BASE_URL ?>/complaints.php" class="sidebar-link <?= $current_page == 'complaints.php' ? 'active' : '' ?>">
                <i class="fas fa-flag"></i> Complaints
            </a>

            <div class="sidebar-section">Settings</div>
            <a href="<?= BASE_URL ?>/owner/profile.php" class="sidebar-link <?= $current_page == 'profile.php' ? 'active' : '' ?>">
                <i class="fas fa-user-shield"></i> Profile & KYC
            </a>

        <?php else: ?>
            <!-- STUDENT SIDEBAR -->
            <div class="sidebar-section">Main</div>
            <a href="<?= BASE_URL ?>/user/dashboard.php" class="sidebar-link <?= $current_page == 'dashboard.php' ? 'active' : '' ?>">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            <a href="<?= BASE_URL ?>/user/bookings.php" class="sidebar-link <?= $current_page == 'bookings.php' ? 'active' : '' ?>">
                <i class="fas fa-calendar-check"></i> My Bookings
            </a>
            <a href="<?= BASE_URL ?>/user/saved.php" class="sidebar-link <?= $current_page == 'saved.php' ? 'active' : '' ?>">
                <i class="fas fa-heart"></i> Saved PGs
            </a>
            <a href="#" onclick="openCompareDemoModal(event)" class="sidebar-link <?= $current_page == 'compare.php' ? 'active' : '' ?>">
                <i class="fas fa-balance-scale"></i> Compare
            </a>

            <div class="sidebar-section">Activity</div>
            <a href="<?= BASE_URL ?>/complaints.php" class="sidebar-link <?= $current_page == 'complaints.php' ? 'active' : '' ?>">
                <i class="fas fa-flag"></i> Complaints
            </a>
            <a href="<?= BASE_URL ?>/user/notifications.php" class="sidebar-link <?= $current_page == 'notifications.php' ? 'active' : '' ?>">
                <i class="fas fa-bell"></i> Notifications
                <?php if ($unread_notifs > 0): ?><span class="badge badge-danger" style="font-size:10px;margin-left:auto"><?= $unread_notifs ?></span><?php endif; ?>
            </a>
            <a href="<?= BASE_URL ?>/user/reviews.php" class="sidebar-link <?= $current_page == 'reviews.php' ? 'active' : '' ?>">
                <i class="fas fa-star"></i> My Reviews
            </a>
            <a href="<?= BASE_URL ?>/user/payments.php" class="sidebar-link <?= $current_page == 'payments.php' ? 'active' : '' ?>">
                <i class="fas fa-receipt"></i> Payments
            </a>

            <div class="sidebar-section">Settings</div>
            <a href="<?= BASE_URL ?>/user/profile.php" class="sidebar-link <?= $current_page == 'profile.php' ? 'active' : '' ?>">
                <i class="fas fa-user"></i> Profile
            </a>
        <?php endif; ?>

        <div class="sidebar-section">System</div>
        <a href="<?= BASE_URL ?>/logout.php" class="sidebar-link" style="color:rgba(255,100,100,.8)">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </nav>
</div>

<!-- Compare Demo Preview Modal -->
<div id="compare-demo-modal" style="display:none;position:fixed;inset:0;background:rgba(7,27,58,0.82);backdrop-filter:blur(4px);z-index:2000;align-items:center;justify-content:center;padding:16px;">
    <div style="position:relative;width:100%;max-width:760px;background:#071b3a;border-radius:16px;overflow:hidden;box-shadow:0 24px 60px rgba(0,0,0,0.45);border:1px solid rgba(255,255,255,0.12);">
        <div style="position:absolute;top:12px;right:12px;display:flex;gap:8px;z-index:10;">
            <button type="button" id="compare-demo-mute-btn" onclick="toggleCompareDemoSound()" aria-label="Toggle sound" style="width:40px;height:40px;border-radius:50%;border:none;background:rgba(7,27,58,0.78);color:#fff;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:15px;">
                <i class="fas fa-volume-up"></i>
            </button>
            <button type="button" onclick="closeCompareDemoModal()" aria-label="Close preview" style="width:40px;height:40px;border-radius:50%;border:none;background:rgba(7,27,58,0.78);color:#fff;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:16px;">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <video id="compare-demo-video" playsinline loop style="display:block;width:100%;max-height:80dvh;object-fit:contain;background:#000;">
            <source src="<?= BASE_URL ?>/assets/videos/compare-demo.mp4" type="video/mp4">
        </video>
    </div>
</div>

<script>
function openCompareDemoModal(e) {
    if (e) e.preventDefault();
    const modal = document.getElementById('compare-demo-modal');
    const video = document.getElementById('compare-demo-video');
    const muteBtn = document.getElementById('compare-demo-mute-btn');
    if (!modal || !video) return;
    modal.style.display = 'flex';
    video.currentTime = 0;
    video.muted = false;
    if (muteBtn) muteBtn.innerHTML = '<i class="fas fa-volume-up"></i>';
    video.play().catch(() => {
        video.muted = true;
        if (muteBtn) muteBtn.innerHTML = '<i class="fas fa-volume-mute"></i>';
        video.play();
    });
}
function closeCompareDemoModal() {
    const modal = document.getElementById('compare-demo-modal');
    const video = document.getElementById('compare-demo-video');
    if (video) video.pause();
    if (modal) modal.style.display = 'none';
}
function toggleCompareDemoSound() {
    const video = document.getElementById('compare-demo-video');
    const muteBtn = document.getElementById('compare-demo-mute-btn');
    if (!video) return;
    video.muted = !video.muted;
    if (muteBtn) {
        muteBtn.innerHTML = video.muted ? '<i class="fas fa-volume-mute"></i>' : '<i class="fas fa-volume-up"></i>';
    }
}
document.getElementById('compare-demo-modal')?.addEventListener('click', function(e) {
    if (e.target === this) closeCompareDemoModal();
});
</script>
