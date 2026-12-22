<?php
// components/navbar.php — Global navigation bar
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/helpers.php';

$is_logged = !empty($_SESSION['user_id']);
$role      = $_SESSION['role'] ?? '';
$user_name = $_SESSION['name'] ?? '';
$user_photo = $_SESSION['profile_photo'] ?? '';
$user_id   = (int)($_SESSION['user_id'] ?? 0);

$unread_count = 0;
if ($is_logged && $user_id) {
    $pdo_nav = get_db();
    $stmt = $pdo_nav->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$user_id]);
    $unread_count = (int)$stmt->fetchColumn();
}

$current_page = basename($_SERVER['PHP_SELF']);
?>
<nav class="navbar">
  <div class="container">
    <div class="navbar-inner">
      <a href="<?= BASE_URL ?>" class="navbar-brand">
        <div class="brand-icon"><i class="fas fa-building"></i></div>
        MUJ<span>STAYS</span>
      </a>

      <ul class="navbar-nav">
        <li><a href="<?= BASE_URL ?>/index.php" class="nav-link <?= $current_page === 'index.php' ? 'active' : '' ?>">Home</a></li>
        <li><a href="<?= BASE_URL ?>/explore.php" class="nav-link <?= $current_page === 'explore.php' ? 'active' : '' ?>">Explore PGs</a></li>
        <li><a href="<?= BASE_URL ?>/about.php" class="nav-link <?= $current_page === 'about.php' ? 'active' : '' ?>">About</a></li>
        <li><a href="<?= BASE_URL ?>/contact.php" class="nav-link <?= $current_page === 'contact.php' ? 'active' : '' ?>">Contact</a></li>

        <?php if ($is_logged): ?>
          <div class="nav-divider"></div>

          <?php if ($role === 'student'): ?>
            <li><a href="<?= BASE_URL ?>/user/bookings.php" class="nav-link <?= $current_page === 'bookings.php' ? 'active' : '' ?>">My Bookings</a></li>
            <li><a href="<?= BASE_URL ?>/user/saved.php"   class="nav-link <?= $current_page === 'saved.php'    ? 'active' : '' ?>">Saved</a></li>
          <?php elseif ($role === 'owner'): ?>
            <li><a href="<?= BASE_URL ?>/owner/listings.php" class="nav-link <?= $current_page === 'listings.php' ? 'active' : '' ?>">My Listings</a></li>
            <li><a href="<?= BASE_URL ?>/owner/bookings.php" class="nav-link <?= $current_page === 'bookings.php' ? 'active' : '' ?>">Bookings</a></li>
          <?php elseif ($role === 'admin'): ?>
            <li><a href="<?= BASE_URL ?>/admin/dashboard.php" class="nav-link">Admin Panel</a></li>
          <?php endif; ?>
        <?php endif; ?>
      </ul>

      <div class="navbar-actions">
        <?php if ($is_logged): ?>
          <!-- Notification Bell -->
          <div class="bell-wrap" style="position:relative">
            <button id="bell-btn" class="btn btn-ghost btn-icon" title="Notifications" aria-label="Notifications">
              <i class="fas fa-bell" style="font-size:18px;color:var(--primary)"></i>
              <?php if ($unread_count > 0): ?>
                <span class="bell-badge"><?= $unread_count > 9 ? '9+' : $unread_count ?></span>
              <?php endif; ?>
            </button>
            <?php require_once __DIR__ . '/notification-bell.php'; ?>
          </div>

          <!-- Profile Dropdown -->
          <div style="position:relative">
            <button id="profile-btn" class="btn btn-ghost profile-btn">
              <?php if ($user_photo): ?>
                <img src="<?= get_asset_url($user_photo) ?>" alt="Profile" class="profile-avatar">
              <?php else: ?>
                <div class="profile-avatar-fallback">
                  <?= strtoupper(mb_substr($user_name, 0, 1)) ?>
                </div>
              <?php endif; ?>
              <span class="profile-name"><?= htmlspecialchars(explode(' ', $user_name)[0]) ?></span>
              <i class="fas fa-chevron-down" style="font-size:11px;color:var(--text-muted)"></i>
            </button>
            <div id="profile-menu" class="profile-menu">
              <div class="profile-menu-header">
                <div class="profile-menu-name"><?= htmlspecialchars($user_name) ?></div>
                <div class="profile-menu-role"><?= ucfirst($role) ?> Account</div>
              </div>
              <?php
              $dash = match($role) {
                'student' => BASE_URL . '/user/dashboard.php',
                'owner'   => BASE_URL . '/owner/dashboard.php',
                'admin'   => BASE_URL . '/admin/dashboard.php',
                default   => BASE_URL . '/',
              };
              $profile = match($role) {
                'student' => BASE_URL . '/user/profile.php',
                'owner'   => BASE_URL . '/owner/profile.php',
                'admin'   => BASE_URL . '/admin/profile.php',
                default   => '',
              };
              ?>
              <a href="<?= $dash ?>" class="profile-menu-item"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
              <?php if ($profile): ?><a href="<?= $profile ?>" class="profile-menu-item"><i class="fas fa-user"></i> My Profile</a><?php endif; ?>
              <?php if ($role === 'student'): ?>
                <a href="<?= BASE_URL ?>/user/notifications.php" class="profile-menu-item"><i class="fas fa-bell"></i> Notifications <?php if ($unread_count > 0): ?><span class="badge badge-danger" style="font-size:11px;padding:2px 6px;margin-left:auto"><?= $unread_count ?></span><?php endif; ?></a>
                <a href="<?= BASE_URL ?>/user/payments.php" class="profile-menu-item"><i class="fas fa-receipt"></i> Payments</a>
              <?php endif; ?>
              <div style="border-top:1px solid var(--border)">
                <a href="<?= BASE_URL ?>/logout.php" class="profile-menu-item danger"><i class="fas fa-sign-out-alt"></i> Logout</a>
              </div>
            </div>
          </div>

        <?php else: ?>
          <a href="<?= BASE_URL ?>/login.php"  class="btn btn-ghost btn-sm">Log In</a>
          <a href="<?= BASE_URL ?>/signup.php" class="btn btn-primary btn-sm">Sign Up Free</a>
        <?php endif; ?>

        <!-- Hamburger -->
        <button class="hamburger" id="hamburger" aria-label="Menu" aria-expanded="false">
          <span></span><span></span><span></span>
        </button>
      </div>
    </div>
  </div>
</nav>

<!-- Mobile Nav Drawer -->
<div class="mobile-nav" id="mobile-nav">
  <a href="<?= BASE_URL ?>/index.php"   class="nav-link"><i class="fas fa-home" style="width:18px;margin-right:8px"></i> Home</a>
  <a href="<?= BASE_URL ?>/explore.php" class="nav-link"><i class="fas fa-search" style="width:18px;margin-right:8px"></i> Explore PGs</a>
  <a href="<?= BASE_URL ?>/about.php"   class="nav-link"><i class="fas fa-info-circle" style="width:18px;margin-right:8px"></i> About</a>
  <a href="<?= BASE_URL ?>/contact.php" class="nav-link"><i class="fas fa-envelope" style="width:18px;margin-right:8px"></i> Contact</a>
  <?php if ($is_logged): ?>
    <hr style="border:none;border-top:1px solid var(--border);margin:8px 0">
    <?php if ($role === 'student'): ?>
      <a href="<?= BASE_URL ?>/user/dashboard.php"  class="nav-link"><i class="fas fa-tachometer-alt" style="width:18px;margin-right:8px"></i> Dashboard</a>
      <a href="<?= BASE_URL ?>/user/bookings.php"   class="nav-link"><i class="fas fa-calendar-check" style="width:18px;margin-right:8px"></i> My Bookings</a>
      <a href="<?= BASE_URL ?>/user/saved.php"      class="nav-link"><i class="fas fa-heart" style="width:18px;margin-right:8px"></i> Saved PGs</a>
      <a href="<?= BASE_URL ?>/user/notifications.php" class="nav-link"><i class="fas fa-bell" style="width:18px;margin-right:8px"></i> Notifications</a>
    <?php elseif ($role === 'owner'): ?>
      <a href="<?= BASE_URL ?>/owner/dashboard.php" class="nav-link"><i class="fas fa-tachometer-alt" style="width:18px;margin-right:8px"></i> Dashboard</a>
      <a href="<?= BASE_URL ?>/owner/listings.php"  class="nav-link"><i class="fas fa-building" style="width:18px;margin-right:8px"></i> My Listings</a>
      <a href="<?= BASE_URL ?>/owner/bookings.php"  class="nav-link"><i class="fas fa-calendar-check" style="width:18px;margin-right:8px"></i> Bookings</a>
    <?php elseif ($role === 'admin'): ?>
      <a href="<?= BASE_URL ?>/admin/dashboard.php" class="nav-link"><i class="fas fa-shield-alt" style="width:18px;margin-right:8px"></i> Admin Panel</a>
    <?php endif; ?>
    <a href="<?= BASE_URL ?>/logout.php" class="nav-link" style="color:var(--danger)"><i class="fas fa-sign-out-alt" style="width:18px;margin-right:8px"></i> Logout</a>
  <?php else: ?>
    <hr style="border:none;border-top:1px solid var(--border);margin:8px 0">
    <a href="<?= BASE_URL ?>/login.php"  class="btn btn-outline btn-w100 mb-8">Log In</a>
    <a href="<?= BASE_URL ?>/signup.php" class="btn btn-primary btn-w100">Sign Up Free</a>
  <?php endif; ?>
</div>

<script>
// Profile dropdown toggle (inline for immediate availability)
document.getElementById('profile-btn')?.addEventListener('click', function(e) {
  e.stopPropagation();
  const m = document.getElementById('profile-menu');
  m.style.display = m.style.display === 'none' ? 'block' : 'none';
  m.style.animation = 'slideDown .2s';
});
document.addEventListener('click', () => {
  const m = document.getElementById('profile-menu');
  if (m) m.style.display = 'none';
});
</script>
