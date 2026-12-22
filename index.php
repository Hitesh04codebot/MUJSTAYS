<?php
// index.php — MUJSTAYS Home Page
session_start();
require_once 'config/config.php';
require_once 'includes/db.php';
require_once 'includes/auth_check.php';
require_once 'includes/helpers.php';

// ---- Fetch data ----
// Featured PGs
$featured_stmt = $pdo->query("
    SELECT p.*, a.name AS area_name,
           (SELECT file_path FROM pg_images WHERE pg_id = p.id AND is_cover = 1 LIMIT 1) AS cover_image
    FROM pg_listings p
    JOIN areas a ON p.area_id = a.id
    WHERE p.status = 'approved' AND p.is_featured = 1 AND p.is_deleted = 0
    ORDER BY p.avg_rating DESC LIMIT 8
");
$featured_pgs = $featured_stmt->fetchAll();

// PG counts by area
$area_stmt = $pdo->query("
    SELECT a.name, COUNT(p.id) AS pg_count
    FROM areas a
    LEFT JOIN pg_listings p ON p.area_id = a.id AND p.status = 'approved' AND p.is_deleted = 0
    GROUP BY a.id ORDER BY pg_count DESC LIMIT 6
");
$area_counts = $area_stmt->fetchAll(PDO::FETCH_KEY_PAIR);

// Stats
$stats_stmt = $pdo->query("
    SELECT
      (SELECT COUNT(*) FROM pg_listings WHERE status='approved' AND is_deleted=0) AS total_pgs,
      (SELECT COUNT(*) FROM users WHERE role='owner' AND is_kyc_verified=1) AS verified_owners,
      (SELECT COUNT(*) FROM bookings WHERE status IN ('confirmed','completed')) AS happy_students,
      (SELECT COUNT(*) FROM areas) AS areas
");
$stats = $stats_stmt->fetch();

// Pinned and Approved reviews for "Real Experiences"
$reviews_stmt = $pdo->query("
    SELECT r.rating, r.review_text, r.created_at, r.is_pinned,
           u.name AS student_name, u.profile_photo,
           p.title AS pg_title, p.slug AS pg_slug
    FROM reviews r
    JOIN users u ON u.id = r.student_id
    JOIN pg_listings p ON p.id = r.pg_id
    WHERE r.is_approved = 1 AND r.is_pinned = 1 AND r.review_text IS NOT NULL
    ORDER BY r.is_pinned DESC, r.rating DESC, r.created_at DESC LIMIT 9
");
$testimonials = $reviews_stmt->fetchAll();

// Recently added PGs
$recent_stmt = $pdo->query("
    SELECT p.*, a.name AS area_name,
           (SELECT file_path FROM pg_images WHERE pg_id = p.id AND is_cover = 1 LIMIT 1) AS cover_image
    FROM pg_listings p
    JOIN areas a ON p.area_id = a.id
    WHERE p.status = 'approved' AND p.is_deleted = 0 AND p.total_reviews > 0 AND p.avg_rating >= 4.0
    ORDER BY p.avg_rating DESC, p.created_at DESC LIMIT 3
");
$recent_pgs = $recent_stmt->fetchAll();

// Fetch full areas list from DB
$areas_db = $pdo->query("SELECT * FROM areas ORDER BY name ASC")->fetchAll();
$areas_icons = [
  'Jagatpura'  => '🏫', 'Govindpura' => '🌆', 'Sitapura' => '🏭', 
  'Tonk Road'  => '🛣️', 'Agra Road' => '🚌', 'Vatika' => '🌿'
];
?>
<!DOCTYPE html>
<html lang="en" data-base-url="<?= BASE_URL ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>MUJSTAYS — Find Your Perfect PG Near Manipal University Jaipur</title>
  <meta name="description" content="MUJSTAYS is the #1 PG discovery and booking platform for MUJ students. Browse 500+ verified PGs near Manipal University Jaipur with photos, prices, and reviews.">
  <meta property="og:title" content="MUJSTAYS — PG Booking for MUJ Students">
  <meta property="og:description" content="Find, compare, and book verified PGs near Manipal University Jaipur.">
  <meta name="csrf-token" content="<?= csrf_token() ?>">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
</head>
<body class="is-home">

<?php require_once 'components/navbar.php'; ?>

<!-- ============ HERO (EDITORIAL) ============ -->
<section class="hero hero-editorial">
  <video class="hero-bg-video" autoplay muted loop playsinline>
    <source src="<?= BASE_URL ?>/assets/images/hero-video.mp4" type="video/mp4">
  </video>
  <div class="container">
    <div class="hero-stage">
      <!-- Oversized Background Typography -->
      <div class="hero-bg-type" aria-hidden="true">
        <span>YOUR NEXT</span>
        <span>HOME</span>
      </div>

      <!-- Foreground Accommodation Photograph -->
      <div class="hero-fg-media">
        <img src="<?= BASE_URL ?>/assets/images/hero-pg.jpg" alt="Modern Student PG Accommodation near MUJ Campus">
      </div>
    </div>

    <!-- Bottom Content & Stats Row -->
    <div class="hero-bottom">
      <div class="hero-bottom-left">
        <div class="hero-eyebrow">
          <i class="fas fa-graduation-cap"></i> Built for MUJ Students
        </div>
        <h1>Find Your Perfect PG <span>Near MUJ Campus</span></h1>
        <p>Discover verified PGs with real photos, genuine reviews, and hassle-free online booking — all within commuting distance of Manipal University Jaipur.</p>
        <a href="<?= BASE_URL ?>/explore.php" class="btn btn-primary btn-lg">Explore Verified PGs <i class="fas fa-arrow-right" style="margin-left:6px;font-size:13px;"></i></a>
      </div>

      <div class="hero-stats hero-bottom-stats">
        <div>
          <div class="hero-stat-num stat-counter tabular-nums" data-target="<?= $stats['total_pgs'] ?>" data-suffix="+"><?= $stats['total_pgs'] ?>+</div>
          <div class="hero-stat-label">Verified PGs</div>
        </div>
        <div>
          <div class="hero-stat-num stat-counter tabular-nums" data-target="<?= $stats['verified_owners'] ?>" data-suffix=""><?= $stats['verified_owners'] ?></div>
          <div class="hero-stat-label">KYC-Verified Owners</div>
        </div>
        <div>
          <div class="hero-stat-num stat-counter tabular-nums" data-target="<?= $stats['happy_students'] ?>" data-suffix="+"><?= $stats['happy_students'] ?>+</div>
          <div class="hero-stat-label">Happy Students</div>
        </div>
        <div>
          <div class="hero-stat-num stat-counter tabular-nums" data-target="<?= $stats['areas'] ?>" data-suffix=""><?= $stats['areas'] ?></div>
          <div class="hero-stat-label">Areas Covered</div>
        </div>
      </div>
    </div>
  </div>
</section>
<script>
window.addEventListener('scroll', function() {
  const y = window.scrollY;
  const nav = document.querySelector('.is-home .navbar');
  if (nav) nav.classList.toggle('scrolled', y > 24);

  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  const bgType = document.querySelector('.hero-bg-type');
  const fgMedia = document.querySelector('.hero-fg-media');
  if (y < 700) {
    if (bgType) {
      bgType.style.transform = `translateY(${y * 0.18}px)`;
      bgType.style.opacity = Math.max(0.08, 1 - y / 520);
    }
    if (fgMedia) {
      fgMedia.style.transform = `translateY(${y * -0.06}px) scale(${1 + y * 0.00012})`;
    }
  }
}, { passive: true });
</script>

<!-- ============ QUICK CATEGORIES ============ -->
<section class="section-sm" style="background:var(--bg2)">
  <div class="container">
    <div class="section-title">
      <div class="accent-line"></div>
      <h2>Find Your Perfect Fit</h2>
      <p>Quickly browse PGs that match your specific needs near MUJ</p>
    </div>
    <div class="location-cards" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px;">
      <a href="<?= BASE_URL ?>/explore.php?gender=male" class="location-card" style="text-decoration:none; background:#fff; border:1px solid var(--border); box-shadow:var(--shadow-sm); color:var(--text); text-align:left; padding:24px;">
        <div style="width:40px;height:40px;border-radius:10px;background:var(--bg2);color:var(--primary);display:grid;place-items:center;font-size:16px;margin-bottom:16px"><i class="fas fa-male"></i></div>
        <h3 style="color:var(--primary);font-size:1.1rem;margin-bottom:6px">Boys PGs</h3>
        <p style="color:var(--text-muted);font-size:14px;margin-bottom:0">Verified male-only accommodations</p>
        <div style="margin-top:16px;font-size:13px;color:var(--accent);font-weight:500">View all <i class="fas fa-arrow-right" style="font-size:11px;margin-left:4px"></i></div>
      </a>
      <a href="<?= BASE_URL ?>/explore.php?gender=female" class="location-card" style="text-decoration:none; background:#fff; border:1px solid var(--border); box-shadow:var(--shadow-sm); color:var(--text); text-align:left; padding:24px;">
        <div style="width:40px;height:40px;border-radius:10px;background:var(--bg2);color:var(--primary);display:grid;place-items:center;font-size:16px;margin-bottom:16px"><i class="fas fa-female"></i></div>
        <h3 style="color:var(--primary);font-size:1.1rem;margin-bottom:6px">Girls PGs</h3>
        <p style="color:var(--text-muted);font-size:14px;margin-bottom:0">Secure female-only accommodations</p>
        <div style="margin-top:16px;font-size:13px;color:var(--accent);font-weight:500">View all <i class="fas fa-arrow-right" style="font-size:11px;margin-left:4px"></i></div>
      </a>
      <a href="<?= BASE_URL ?>/explore.php?distance=0.5" class="location-card" style="text-decoration:none; background:#fff; border:1px solid var(--border); box-shadow:var(--shadow-sm); color:var(--text); text-align:left; padding:24px;">
        <div style="width:40px;height:40px;border-radius:10px;background:var(--bg2);color:var(--primary);display:grid;place-items:center;font-size:16px;margin-bottom:16px"><i class="fas fa-walking"></i></div>
        <h3 style="color:var(--primary);font-size:1.1rem;margin-bottom:6px">Walking Distance</h3>
        <p style="color:var(--text-muted);font-size:14px;margin-bottom:0">Within 500m of MUJ Main Gate</p>
        <div style="margin-top:16px;font-size:13px;color:var(--accent);font-weight:500">View all <i class="fas fa-arrow-right" style="font-size:11px;margin-left:4px"></i></div>
      </a>
      <a href="<?= BASE_URL ?>/explore.php?amenities[]=has_food" class="location-card" style="text-decoration:none; background:#fff; border:1px solid var(--border); box-shadow:var(--shadow-sm); color:var(--text); text-align:left; padding:24px;">
        <div style="width:40px;height:40px;border-radius:10px;background:var(--bg2);color:var(--primary);display:grid;place-items:center;font-size:16px;margin-bottom:16px"><i class="fas fa-utensils"></i></div>
        <h3 style="color:var(--primary);font-size:1.1rem;margin-bottom:6px">With Food/Mess</h3>
        <p style="color:var(--text-muted);font-size:14px;margin-bottom:0">Includes daily healthy meals</p>
        <div style="margin-top:16px;font-size:13px;color:var(--accent);font-weight:500">View all <i class="fas fa-arrow-right" style="font-size:11px;margin-left:4px"></i></div>
      </a>
    </div>
  </div>
</section>

<!-- ============ FEATURED PGS ============ -->
<?php if (!empty($featured_pgs)): ?>
<section class="section">
  <div class="container">
    <div class="section-title">
      <div class="accent-line"></div>
      <h2>Featured PGs</h2>
      <p>Handpicked, premium PGs recommended by the MUJSTAYS team</p>
    </div>
    <div class="pg-grid">
      <?php foreach ($featured_pgs as $pg): ?>
        <?php require 'components/pg-card.php'; ?>
      <?php endforeach; ?>
    </div>
    <div style="text-align:center;margin-top:40px">
      <a href="<?= BASE_URL ?>/explore.php" class="btn btn-outline-accent btn-lg">
        <i class="fas fa-th-large"></i> View All PGs
      </a>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ============ HOW IT WORKS ============ -->
<section class="section" style="background:var(--bg2)">
  <div class="container">
    <div class="section-title">
      <div class="accent-line"></div>
      <h2>How MUJSTAYS Works</h2>
      <p>Finding your perfect PG in Jaipur has never been easier</p>
    </div>
    <div class="steps">
      <div class="step">
        <div class="step-icon" style="background:var(--primary);color:#fff;font-size:20px"><i class="fas fa-search"></i></div>
        <h3>Search & Filter</h3>
        <p>Browse verified PGs. Filter by area, budget, room type, gender preference, and amenities to find your match.</p>
      </div>
      <div class="step">
        <div class="step-icon" style="background:var(--primary);color:#fff;font-size:20px"><i class="fas fa-balance-scale"></i></div>
        <h3>Compare & Book</h3>
        <p>Compare up to 3 PGs side-by-side. Chat with owners directly. Book online with no middlemen or hidden fees.</p>
      </div>
      <div class="step">
        <div class="step-icon" style="background:var(--primary);color:#fff;font-size:20px"><i class="fas fa-key"></i></div>
        <h3>Move In & Review</h3>
        <p>Get a booking confirmation. Move in on your chosen date and leave a review to help future MUJ students.</p>
      </div>
    </div>
  </div>
</section>

<!-- ============ RECENTLY ADDED ============ -->
<?php if (!empty($recent_pgs)): ?>
<section class="section">
  <div class="container">
    <div class="section-title">
      <div class="accent-line"></div>
      <h2>Recently Added PGs</h2>
      <p>Fresh listings just added to the platform</p>
    </div>
    <div class="pg-grid">
      <?php foreach ($recent_pgs as $pg): ?>
        <?php require 'components/pg-card.php'; ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ============ STATS BAR ============ -->
<section class="stats-section" style="background: linear-gradient(rgba(7,27,58,0.78), rgba(7,27,58,0.78)), url('<?= BASE_URL ?>/assets/images/hero-living.jpg') center/cover no-repeat; padding:56px 0">
  <div class="container">
    <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:32px;text-align:center">
      <div>
        <div style="font-size:2.5rem;font-weight:600;color:#fff;font-family:var(--font-head)" class="stat-counter tabular-nums" data-target="<?= $stats['total_pgs'] ?>" data-suffix="+"><?= $stats['total_pgs'] ?>+</div>
        <div style="color:rgba(255,255,255,.78);margin-top:4px;font-size:14px">PGs Listed</div>
      </div>
      <div>
        <div style="font-size:2.5rem;font-weight:600;color:#fff;font-family:var(--font-head)" class="stat-counter tabular-nums" data-target="<?= $stats['verified_owners'] ?>"><?= $stats['verified_owners'] ?></div>
        <div style="color:rgba(255,255,255,.78);margin-top:4px;font-size:14px">Verified Owners</div>
      </div>
      <div>
        <div style="font-size:2.5rem;font-weight:600;color:#fff;font-family:var(--font-head)" class="stat-counter tabular-nums" data-target="<?= $stats['happy_students'] ?>" data-suffix="+"><?= $stats['happy_students'] ?>+</div>
        <div style="color:rgba(255,255,255,.78);margin-top:4px;font-size:14px">Happy Residents</div>
      </div>
      <div>
        <div style="font-size:2.5rem;font-weight:600;color:#fff;font-family:var(--font-head)" class="stat-counter tabular-nums" data-target="<?= $stats['areas'] ?>"><?= $stats['areas'] ?></div>
        <div style="color:rgba(255,255,255,.78);margin-top:4px;font-size:14px">Areas Covered</div>
      </div>
    </div>
  </div>
</section>

<!-- ============ REAL EXPERIENCES ============ -->
<?php if (!empty($testimonials)): ?>
<section class="section" style="background:var(--bg2);">
  <div class="container">
    <div class="section-title">
      <div class="accent-line"></div>
      <h2>Real Experiences, Real Stays</h2>
      <p>Genuine feedback from students living in MUJSTAYS verified PGs</p>
    </div>
    
    <div class="pg-grid" style="grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));">
      <?php foreach ($testimonials as $t): ?>
      <div class="testimonial-card" style="display:flex; flex-direction:column; height:100%; position:relative; <?= $t['is_pinned'] ? 'border:1px solid var(--accent); box-shadow:inset 3px 0 0 var(--accent);' : '' ?>">
        <?php if($t['is_pinned']): ?>
            <div style="position:absolute; top:14px; right:16px; color:var(--accent); font-size:12px; font-weight:500;">
                <i class="fas fa-thumbtack" style="font-size:11px;margin-right:4px"></i>Featured
            </div>
        <?php endif; ?>

        <div class="stars" style="margin-bottom:12px">
          <?php for ($i = 1; $i <= 5; $i++): ?>
            <i class="fas fa-star" style="<?= $i > $t['rating'] ? 'color:#cbd5e1' : 'color:#d97706' ?>"></i>
          <?php endfor; ?>
        </div>
        
        <p class="testimonial-text" style="font-size:1rem; line-height:1.6; flex-grow:1; margin-bottom:24px; color:var(--text);">"<?= htmlspecialchars($t['review_text']) ?>"</p>
        
        <div class="testimonial-author" style="margin-top:auto; padding-top:16px; border-top:1px solid var(--border);">
          <div style="width:44px;height:44px;background:var(--primary);border-radius:50%;display:grid;place-items:center;color:#fff;font-weight:600;font-size:16px;flex-shrink:0;overflow:hidden">
            <?php if (!empty($t['profile_photo'])): ?>
              <img src="<?= get_asset_url($t['profile_photo']) ?>" style="width:100%;height:100%;object-fit:cover">
            <?php else: ?>
              <?= strtoupper(mb_substr($t['student_name'], 0, 1)) ?>
            <?php endif; ?>
          </div>
          <div style="min-width:0">
            <div class="testimonial-name" style="font-weight:600; color:var(--primary);"><?= htmlspecialchars($t['student_name']) ?></div>
            <div class="testimonial-meta" style="font-size:12px; color:var(--text-muted); white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                Staying at <a href="<?= BASE_URL ?>/pg-detail.php?slug=<?= $t['pg_slug'] ?>" style="color:var(--accent); font-weight:500; text-decoration:none;"><?= htmlspecialchars($t['pg_title']) ?></a>
            </div>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    
    <div style="text-align:center; margin-top:48px;">
        <p style="color:var(--text-muted); font-size:14px;">Want to share your experience? <a href="<?= BASE_URL ?>/user/bookings.php" style="color:var(--primary); font-weight:600;">Rate your stay</a></p>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ============ OWNER CTA ============ -->
<section class="section">
  <div class="container">
    <div class="cta-banner" style="background: linear-gradient(rgba(7,27,58,0.76), rgba(7,27,58,0.76)), url('<?= BASE_URL ?>/assets/images/hero-pg.jpg') center/cover no-repeat;">
      <div style="font-size:32px;margin-bottom:16px;color:rgba(255,255,255,.9)"><i class="fas fa-building"></i></div>
      <h2>Are You a PG Owner?</h2>
      <p>List your property on MUJSTAYS and reach 10,000+ MUJ students actively searching for accommodation. Free to list, no upfront costs.</p>
      <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap">
        <a href="<?= BASE_URL ?>/signup.php?role=owner" class="btn btn-accent btn-xl">
          <i class="fas fa-plus"></i> List Your PG Free
        </a>
        <a href="<?= BASE_URL ?>/about.php" class="btn btn-outline" style="color:#fff !important;border-color:rgba(255,255,255,.55)">
          Learn More
        </a>
      </div>
    </div>
  </div>
</section>

<?php require_once 'components/footer.php'; ?>
</body>
</html>

