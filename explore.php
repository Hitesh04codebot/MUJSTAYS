<?php
// explore.php — Explore / All Listings Page
session_start();
require_once 'config/config.php';
require_once 'includes/db.php';
require_once 'includes/auth_check.php';
require_once 'includes/helpers.php';

// ---- Build dynamic WHERE clause from GET params ----
$where   = ["p.status = 'approved'", "p.is_deleted = 0"];
$params  = [];

$q         = trim($_GET['q'] ?? '');
$gender    = trim($_GET['gender'] ?? '');
$min_price = (int)($_GET['min_price'] ?? 0);
$max_price = (int)($_GET['max_price'] ?? 0);
$distance  = (float)($_GET['distance'] ?? 0);
$sort      = $_GET['sort'] ?? 'relevance';
$room_types= (array)($_GET['room_type'] ?? []);
$amenities = (array)($_GET['amenities'] ?? []);
$property_type = in_array($_GET['property_type'] ?? '', ['pg', 'flat'], true) ? $_GET['property_type'] : '';

if ($q) {
    $where[] = "(p.title LIKE ? OR a.name LIKE ? OR p.address LIKE ?)";
    $params  = array_merge($params, ["%$q%", "%$q%", "%$q%"]);
}

if ($gender) {
    $where[] = "p.gender_preference = ?";
    $params[] = $gender;
}

if ($property_type) {
    $where[] = "p.property_type = ?";
    $params[] = $property_type;
}
if ($min_price > 0) {
    $where[] = "p.price_min >= ?";
    $params[] = $min_price;
}
if ($max_price > 0) {
    $where[] = "p.price_max <= ?";
    $params[] = $max_price;
}
if ($distance > 0) {
    $where[] = "p.distance_from_muj <= ?";
    $params[] = $distance;
}
if (!empty($room_types)) {
    $placeholders = implode(',', array_fill(0, count($room_types), '?'));
    $where[] = "EXISTS (SELECT 1 FROM room_types rt WHERE rt.pg_id = p.id AND rt.type IN ($placeholders))";
    $params = array_merge($params, $room_types);
}
$amenity_flags = ['has_wifi','has_ac','has_food','has_parking','has_laundry','has_gym','has_cctv','has_warden','has_transport'];
foreach ($amenities as $am) {
    if (in_array($am, $amenity_flags)) $where[] = "p.$am = 1";
}

$where_sql = implode(' AND ', $where);

// Count total results
$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM pg_listings p JOIN areas a ON p.area_id = a.id WHERE $where_sql");
$count_stmt->execute($params);
$total = (int)$count_stmt->fetchColumn();

// Pagination
$pag = paginate($total, 12);

// Sort
$order_sql = match($sort) {
    'price_asc'  => 'p.price_min ASC',
    'price_desc' => 'p.price_max DESC',
    'rating'     => 'p.avg_rating DESC, p.total_reviews DESC',
    'newest'     => 'p.created_at DESC',
    'distance'   => 'p.distance_from_muj ASC',
    default      => 'p.is_featured DESC, p.avg_rating DESC',
};

// Fetch PGs
$stmt = $pdo->prepare("
    SELECT p.*, a.name AS area_name,
           (SELECT file_path FROM pg_images WHERE pg_id = p.id AND is_cover = 1 LIMIT 1) AS cover_image,
           u.name AS owner_name, u.is_kyc_verified
    FROM pg_listings p
    JOIN users u ON u.id = p.owner_id
    JOIN areas a ON a.id = p.area_id
    WHERE $where_sql
    ORDER BY $order_sql
    LIMIT {$pag['per_page']} OFFSET {$pag['offset']}
");
$stmt->execute($params);
$listings = $stmt->fetchAll();

// Pagination URL
$get_without_page = array_filter($_GET, fn($k) => $k !== 'page', ARRAY_FILTER_USE_KEY);
$base_paginate_url = '?' . http_build_query($get_without_page);
?>
<!DOCTYPE html>
<html lang="en" data-base-url="<?= BASE_URL ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Explore PGs Near MUJ — MUJSTAYS</title>
  <meta name="description" content="Browse <?= $total ?> verified PGs near Manipal University Jaipur. Filter by price, amenities, gender preference and more.">
  <meta name="csrf-token" content="<?= csrf_token() ?>">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
</head>
<body class="has-editorial-hero">

<?php require_once 'components/navbar.php'; ?>

<!-- Editorial Page Hero -->
<section class="editorial-subhero">
  <div class="container">
    <div class="hero-stage">
      <div class="hero-bg-type" aria-hidden="true">
        <span>FIND YOUR</span>
        <span>SPACE</span>
      </div>
      <div class="hero-fg-media">
        <img src="<?= BASE_URL ?>/assets/images/hero-pg.jpg" alt="Verified Student PG Accommodation near MUJ">
      </div>
    </div>

    <div class="editorial-subhero-bottom">
      <div>
        <div class="breadcrumb" style="margin-bottom:8px">
          <a href="<?= BASE_URL ?>">Home</a>
          <span class="breadcrumb-sep">›</span>
          <span>Explore PGs</span>
        </div>
        <h1>Explore PGs Near MUJ</h1>
        <p class="tabular-nums">
          <?= number_format($total) ?> verified PG<?= $total !== 1 ? 's' : '' ?> found
          <?= $q ? "matching <strong>\"" . htmlspecialchars($q) . "\"</strong>" : '' ?>
        </p>
      </div>
      <div class="view-toggle" style="display:flex; background: rgba(10,47,92,0.65); padding: 5px; border-radius: 30px; border: 1px solid rgba(120,199,232,0.2);">
        <button id="btn-grid-view" type="button" onclick="setExploreView('grid')" class="btn btn-sm active" style="border-radius: 25px; padding: 6px 20px; background: var(--primary); color: #fff;"><i class="fas fa-th-large"></i> Grid</button>
        <button id="btn-map-view" type="button" onclick="setExploreView('map')" class="btn btn-sm" style="border-radius: 25px; padding: 6px 20px; background:none; color: rgba(221,244,255,0.75);"><i class="fas fa-map-marked-alt"></i> Map</button>
      </div>
    </div>
  </div>
</section>
<script>
window.addEventListener('scroll', function() {
  const nav = document.querySelector('.has-editorial-hero .navbar');
  if (nav) nav.classList.toggle('scrolled', window.scrollY > 24);
}, { passive: true });
</script>

<div class="section-sm">
  <div class="container">

    <!-- Mobile filter toggle -->
    <div style="display:none" id="mobile-filter-toggle">
      <button onclick="document.getElementById('filter-sidebar').style.display = document.getElementById('filter-sidebar').style.display === 'block' ? 'none' : 'block'" class="btn btn-outline btn-w100 mb-16">
        <i class="fas fa-sliders-h"></i> Show / Hide Filters
      </button>
    </div>

    <div class="explore-layout">
      <!-- Filter Sidebar -->
      <?php require_once 'components/filter-sidebar.php'; ?>

      <!-- Results -->
      <div id="explore-results">
        <!-- Toolbar -->
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;flex-wrap:wrap;gap:12px">
          <div class="tabular-nums" style="font-size:14px;color:var(--text-muted)">
            Showing <strong><?= count($listings) ?></strong> of <strong><?= $total ?></strong> PGs
            <?php if ($pag['total_pages'] > 1): ?>
              — Page <?= $pag['current'] ?> of <?= $pag['total_pages'] ?>
            <?php endif; ?>
          </div>
          <div style="display:flex;gap:8px;align-items:center">
            <select class="form-select" style="width:auto" onchange="window.location.href=this.value">
              <?php foreach ([''=>'All Types','pg'=>'PG Only','flat'=>'Flat Only'] as $ptVal => $ptLbl):
                $ptUrl = '?' . http_build_query(array_merge($_GET, ['property_type'=>$ptVal, 'page'=>1]));
              ?>
                <option value="<?= $ptUrl ?>" <?= $property_type === $ptVal ? 'selected' : '' ?>><?= $ptLbl ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <!-- Active filter pills -->
        <?php if ($q || $gender || $min_price || $max_price || $distance || !empty($room_types) || !empty($amenities)): ?>
        <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:16px">
          <?php if ($q): ?><span class="badge badge-info" style="cursor:pointer" onclick="window.location.href='<?= BASE_URL ?>/explore.php?' + '<?= http_build_query(array_filter($_GET, fn($k)=>$k!=='q', ARRAY_FILTER_USE_KEY)) ?>'"><i class="fas fa-search" style="font-size:10px;margin-right:4px"></i> "<?= htmlspecialchars($q) ?>" <i class="fas fa-times" style="font-size:10px;margin-left:4px"></i></span><?php endif; ?>

          <?php if ($gender): ?><span class="badge badge-info"><?= $gender === 'male' ? 'Boys' : 'Girls' ?></span><?php endif; ?>
          <?php if ($min_price || $max_price): ?><span class="badge badge-info tabular-nums">₹<?= number_format($min_price) ?> – ₹<?= number_format($max_price) ?></span><?php endif; ?>
          <a href="<?= BASE_URL ?>/explore.php" class="badge badge-danger" style="cursor:pointer"><i class="fas fa-redo" style="font-size:10px;margin-right:4px"></i> Clear All</a>
        </div>
        <?php endif; ?>

        <!-- Results Grid -->
        <?php if (empty($listings)): ?>
          <div class="empty-state">
            <i class="fas fa-home"></i>
            <h3>No PGs Found</h3>
            <p>We couldn't find PGs matching your filters. Try adjusting your search criteria.</p>
            <a href="<?= BASE_URL ?>/explore.php" class="btn btn-primary">Clear All Filters</a>
          </div>
        <?php else: ?>
          <div class="pg-grid" id="explore-grid-view">
            <?php foreach ($listings as $pg): ?>
              <?php require 'components/pg-card.php'; ?>
            <?php endforeach; ?>
          </div>
          <div id="explore-map-view" style="display:none; height:540px; border-radius:16px; border:1px solid var(--border); overflow:hidden; margin-bottom:24px;"></div>
          <?= pagination_html($pag, $base_paginate_url) ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>


<?php require_once 'components/footer.php'; ?>
<style>
@media(max-width:991px){#mobile-filter-toggle{display:block!important}#filter-sidebar{display:none}}
@keyframes viewFadeSlide {
  from { opacity: 0; transform: translateY(14px) scale(0.985); }
  to   { opacity: 1; transform: translateY(0) scale(1); }
}
.view-animate { animation: viewFadeSlide 0.42s cubic-bezier(.22, 1, .36, 1) both; }
</style>
<script>
let exploreMap = null;
const exploreListings = <?= json_encode(array_map(fn($p) => [
  'id'    => (int)$p['id'],
  'title' => $p['title'],
  'slug'  => $p['slug'],
  'price' => format_currency($p['price_min']),
  'area'  => $p['area_name'] ?? 'Near MUJ',
  'lat'   => !empty($p['latitude']) ? (float)$p['latitude'] : null,
  'lng'   => !empty($p['longitude']) ? (float)$p['longitude'] : null,
], $listings)) ?>;

function setExploreView(mode) {
  const grid = document.getElementById('explore-grid-view');
  const mapEl = document.getElementById('explore-map-view');
  const btnGrid = document.getElementById('btn-grid-view');
  const btnMap = document.getElementById('btn-map-view');
  if (!grid || !mapEl) return;

  if (mode === 'map') {
    grid.style.display = 'none';
    mapEl.style.display = 'block';
    mapEl.classList.remove('view-animate');
    void mapEl.offsetWidth;
    mapEl.classList.add('view-animate');
    btnMap.style.background = 'var(--primary)'; btnMap.style.color = '#fff';
    btnGrid.style.background = 'none'; btnGrid.style.color = 'rgba(221,244,255,0.75)';
    if (!exploreMap) {
      exploreMap = L.map('explore-map-view').setView([26.8439, 75.5652], 12);
      L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors'
      }).addTo(exploreMap);
      exploreListings.forEach((pg, i) => {
        const lat = pg.lat ?? (26.8439 + (i % 5 - 2) * 0.003);
        const lng = pg.lng ?? (75.5652 + (Math.floor(i / 5) - 1) * 0.004);
        L.marker([lat, lng]).addTo(exploreMap)
          .bindPopup(`<strong>${pg.title}</strong><br>${pg.area} · ${pg.price}/mo<br><a href="<?= BASE_URL ?>/pg-detail.php?id=${pg.id}">View PG &rarr;</a>`);
      });
    }
    setTimeout(() => {
      exploreMap.invalidateSize();
      exploreMap.flyTo([26.8439, 75.5652], 14, { duration: 0.9 });
    }, 120);
  } else {
    mapEl.style.display = 'none';
    grid.style.display = 'grid';
    grid.classList.remove('view-animate');
    void grid.offsetWidth;
    grid.classList.add('view-animate');
    btnGrid.style.background = 'var(--primary)'; btnGrid.style.color = '#fff';
    btnMap.style.background = 'none'; btnMap.style.color = 'rgba(221,244,255,0.75)';
  }
}
</script>
</body>
</html>

