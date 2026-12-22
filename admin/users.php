<?php
// admin/users.php — User Management
session_start();
require_once '../config/config.php';
require_once '../includes/db.php';
require_once '../includes/auth_check.php';
require_once '../includes/helpers.php';

require_auth('admin');

if ($_SERVER['REQUEST_METHOD']==='POST' && verify_csrf()) {
    $uid2  = (int)($_POST['user_id']??0);
    $action= $_POST['action']??'';
    if ($uid2 && $uid2 !== current_user_id()) {
        if ($action==='block')       $pdo->prepare("UPDATE users SET is_active=0 WHERE id=?")->execute([$uid2]);
        elseif ($action==='unblock') $pdo->prepare("UPDATE users SET is_active=1 WHERE id=?")->execute([$uid2]);
        elseif ($action==='verify_kyc') {
            $pdo->prepare("UPDATE users SET is_kyc_verified=1 WHERE id=?")->execute([$uid2]);
            $pdo->prepare("UPDATE kyc_documents SET status='approved',reviewed_at=NOW() WHERE owner_id=? AND status='pending'")->execute([$uid2]);
            create_notification($pdo,$uid2,'kyc_approved','KYC Verified! ✅','Your identity has been verified. Your listings are now eligible for approval.','/owner/profile.php');
            flash_set('success','KYC verified for user.');
        } elseif ($action==='reject_kyc') {
            $pdo->prepare("UPDATE users SET is_kyc_verified=0 WHERE id=?")->execute([$uid2]);
            $pdo->prepare("UPDATE kyc_documents SET status='rejected',reviewed_at=NOW() WHERE owner_id=? AND status='pending'")->execute([$uid2]);
            create_notification($pdo,$uid2,'kyc_rejected','KYC Not Approved','Your KYC verification was not approved. Please re-upload valid documents.','/owner/profile.php');
            flash_set('success','KYC rejected.');
        }
    }
    header('Location: users.php'); exit;
}

$role_filter = $_GET['role']??'all';
$q = trim($_GET['q']??'');
$filter = $_GET['filter']??'';
$where='1=1'; $params=[];
if (in_array($role_filter,['student','owner','admin'])) { $where.=" AND u.role=?"; $params[]=$role_filter; }
if ($q) { $where.=" AND (u.name LIKE ? OR u.email LIKE ?)"; $params[]="%$q%"; $params[]="%$q%"; }
if ($filter==='kyc_pending') { $where.=" AND u.role='owner' AND EXISTS (SELECT 1 FROM kyc_documents WHERE owner_id=u.id AND status='pending')"; }
if ($filter==='blocked') { $where.=" AND u.is_active=0"; }

$total=$pdo->prepare("SELECT COUNT(*) FROM users u WHERE $where"); $total->execute($params); $total=(int)$total->fetchColumn();
$pag=paginate($total,20);
$users=$pdo->prepare("SELECT u.*, 
    (SELECT COUNT(*) FROM pg_listings WHERE owner_id=u.id AND status='approved') AS active_listings, 
    (SELECT COUNT(*) FROM bookings WHERE student_id=u.id) AS total_bookings,
    k.file_path AS kyc_path, k.doc_type AS kyc_type, k.status AS kyc_status
    FROM users u 
    LEFT JOIN kyc_documents k ON k.id = (SELECT id FROM kyc_documents WHERE owner_id=u.id ORDER BY created_at DESC LIMIT 1)
    WHERE $where 
    ORDER BY u.created_at DESC LIMIT {$pag['per_page']} OFFSET {$pag['offset']}");

$users->execute($params); $users=$users->fetchAll();
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>User Management — MUJSTAYS Admin</title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head><body>
<?php require_once '../components/navbar.php'; ?>
<div class="dashboard-layout">
  <?php require_once '../components/sidebar.php'; ?>
  <div class="main-content">
    <?php if ($m=flash_get('success')): ?><div class="alert alert-success" data-dismiss="4000"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($m) ?></div><?php endif; ?>
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;flex-wrap:wrap;gap:12px">
      <h2 style="margin:0">User Management <span style="font-size:16px;color:var(--text-muted);font-weight:400">(<?= $total ?>)</span></h2>
      <form method="GET" style="display:flex;gap:8px;flex-wrap:wrap">
        <input type="hidden" name="role" value="<?= htmlspecialchars($role_filter) ?>">
        <div class="input-group"><i class="fas fa-search input-icon"></i>
        <input type="text" name="q" class="form-control" placeholder="Search name or email…" value="<?= htmlspecialchars($q) ?>"></div>
        <button type="submit" class="btn btn-primary btn-sm">Search</button>
      </form>
    </div>
    <!-- Role tabs -->
    <div style="display:flex;gap:8px;margin-bottom:24px;flex-wrap:wrap">
      <?php foreach(['all'=>'👥 All','student'=>'🎓 Students','owner'=>'🏘️ Owners','admin'=>'⚙️ Admins'] as $k=>$v): ?>
        <a href="?role=<?= $k ?>&q=<?= urlencode($q) ?>" class="btn <?= $role_filter===$k?'btn-primary':'btn-secondary' ?> btn-sm"><?= $v ?></a>
      <?php endforeach; ?>
      <a href="?filter=kyc_pending" class="btn <?= $filter==='kyc_pending'?'btn-warning':'btn-secondary' ?> btn-sm">⏳ KYC Pending</a>
      <a href="?filter=blocked"     class="btn <?= $filter==='blocked'?'btn-danger':'btn-secondary' ?> btn-sm">🚫 Blocked</a>
    </div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>User</th><th>Role</th><th>Status</th><th>KYC</th><th>Activity</th><th>Joined</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach($users as $u):
            $kyc_url = '';
            if (!empty($u['kyc_path'])) {
              $kyc_url = preg_match('#^https?://#i', $u['kyc_path']) ? $u['kyc_path'] : BASE_URL . '/' . ltrim($u['kyc_path'], '/');
            }
            $u_status = !$u['is_active'] ? 'Blocked' : ($u['is_verified'] ? 'Active' : 'Unverified');
            $u_activity = $u['role'] === 'student'
              ? ($u['total_bookings'] . ' booking' . ($u['total_bookings'] != 1 ? 's' : ''))
              : ($u['role'] === 'owner' ? ($u['active_listings'] . ' active listing' . ($u['active_listings'] != 1 ? 's' : '')) : '—');
            $u_kyc_label = $u['is_kyc_verified'] ? 'Verified' : (!empty($u['kyc_status']) ? ucfirst($u['kyc_status']) : 'No Upload');
            $u_payload = htmlspecialchars(json_encode([
              'name' => $u['name'],
              'email' => $u['email'],
              'phone' => $u['phone'] ?: 'Not provided',
              'role' => ucfirst($u['role']),
              'status' => $u_status,
              'joined' => date('d M Y', strtotime($u['created_at'])),
              'activity' => $u_activity,
              'business_name' => $u['business_name'] ?? '',
              'property_address' => $u['property_address'] ?? '',
              'kyc_status' => $u['role'] === 'owner' ? $u_kyc_label : '',
              'kyc_type' => $u['kyc_type'] ?? '',
              'kyc_url' => $kyc_url,
            ]), ENT_QUOTES, 'UTF-8');
          ?>
          <tr>
            <td>
              <div style="display:flex;align-items:center;gap:10px;cursor:pointer" data-user="<?= $u_payload ?>" onclick="openUserProfileModal(this)" title="Click to view profile details">
                <div style="width:36px;height:36px;background:linear-gradient(135deg,var(--primary),var(--accent));border-radius:50%;display:grid;place-items:center;color:#fff;font-weight:700;font-size:13px;flex-shrink:0"><?= strtoupper(mb_substr($u['name'],0,1)) ?></div>
                <div>
                  <div style="font-weight:600;font-size:14px;color:var(--primary)"><?= htmlspecialchars($u['name']) ?></div>
                  <div style="font-size:12px;color:var(--text-muted)"><?= htmlspecialchars($u['email']) ?></div>
                  <?php if ($u['phone']): ?><div style="font-size:11px;color:var(--text-muted)"><?= htmlspecialchars($u['phone']) ?></div><?php endif; ?>
                </div>
              </div>
            </td>
            <td><span class="badge <?= ['student'=>'badge-info','owner'=>'badge-blue','admin'=>'badge-primary'][$u['role']]??'badge-secondary' ?>"><?= ucfirst($u['role']) ?></span></td>
            <td>
              <?php if (!$u['is_active']): ?><span class="badge badge-danger">Blocked</span>
              <?php elseif ($u['is_verified']): ?><span class="badge badge-success">Active</span>
              <?php else: ?><span class="badge badge-warning">Unverified</span><?php endif; ?>
            </td>
            <td>
              <?php if ($u['role']==='owner'):
                $kyc_url = '';
                if (!empty($u['kyc_path'])) {
                  $kyc_url = preg_match('#^https?://#i', $u['kyc_path']) ? $u['kyc_path'] : BASE_URL . '/' . ltrim($u['kyc_path'], '/');
                }
              ?>
                <?php if ($u['is_kyc_verified']): ?><span class="badge badge-success">✓ Verified</span>
                <?php elseif ($u['kyc_status'] === 'rejected'): ?>
                  <span class="badge badge-danger">Rejected</span>
                  <?php if ($kyc_url): ?>
                    <div style="margin-top:6px"><a href="<?= htmlspecialchars($kyc_url) ?>" target="_blank" title="View full ID"><img src="<?= htmlspecialchars($kyc_url) ?>" alt="ID Proof" style="width:64px;height:42px;object-fit:cover;border-radius:6px;border:1px solid var(--border);display:block"></a></div>
                  <?php endif; ?>
                <?php elseif ($u['kyc_status'] === 'pending'): ?>
                  <span class="badge badge-warning">Pending</span>
                  <div style="margin-top:6px">
                    <button type="button" class="btn btn-outline btn-sm" style="padding:3px 8px;font-size:11px"
                            onclick="openKycModal(<?= (int)$u['id'] ?>, <?= htmlspecialchars(json_encode($u['name']), ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars(json_encode($u['kyc_type'] ?? 'Government ID'), ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars(json_encode($kyc_url), ENT_QUOTES, 'UTF-8') ?>)">
                      <i class="fas fa-id-card"></i> View Full ID
                    </button>
                  </div>
                <?php else: ?>
                  <span class="badge badge-ghost">No Upload</span>
                <?php endif; ?>
              <?php else: ?>—<?php endif; ?>
            </td>
            <td style="font-size:12px;color:var(--text-muted)">
              <?php if ($u['role']==='student'): ?><?= $u['total_bookings'] ?> booking<?=$u['total_bookings']!=1?'s':''?>
              <?php elseif ($u['role']==='owner'): ?><?= $u['active_listings'] ?> active listing<?=$u['active_listings']!=1?'s':''?><?php endif; ?>
            </td>
            <td style="font-size:12px;color:var(--text-muted)"><?= date('d M Y',strtotime($u['created_at'])) ?></td>
            <td>
              <?php if ($u['id'] !== current_user_id()): ?>
              <form method="POST" style="display:inline">
                <?= csrf_field() ?><input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                <?php if ($u['is_active']): ?>
                  <button name="action" value="block" class="btn btn-danger btn-sm" onclick="return confirm('Block this user?')" title="Block user">🚫</button>
                <?php else: ?>
                  <button name="action" value="unblock" class="btn btn-success btn-sm" onclick="return confirm('Unblock this user?')" title="Unblock">✓</button>
                <?php endif; ?>
              </form>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?= pagination_html($pag,'?role='.$role_filter.'&q='.urlencode($q)) ?>
  </div>
</div>
<?php require_once '../components/footer.php'; ?>

<!-- User Profile Modal -->
<div class="modal-overlay" id="user-profile-modal" onclick="if(event.target===this)this.classList.remove('open')">
  <div class="modal" style="max-width:520px">
    <button class="modal-close" onclick="document.getElementById('user-profile-modal').classList.remove('open')">&times;</button>
    <div style="display:flex;align-items:center;gap:14px;margin-bottom:18px">
      <div id="upm-avatar" style="width:50px;height:50px;background:linear-gradient(135deg,var(--primary),var(--accent));border-radius:50%;display:grid;place-items:center;color:#fff;font-weight:700;font-size:18px;flex-shrink:0"></div>
      <div>
        <h3 id="upm-name" style="margin:0 0 4px 0;color:var(--primary)"></h3>
        <div style="display:flex;gap:6px;align-items:center">
          <span id="upm-role" class="badge badge-info"></span>
          <span id="upm-status" class="badge"></span>
        </div>
      </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;background:var(--bg2);padding:14px;border-radius:10px;font-size:13px;margin-bottom:16px">
      <div><div style="color:var(--text-muted);font-size:11px">Email</div><div id="upm-email" style="font-weight:600;word-break:break-all"></div></div>
      <div><div style="color:var(--text-muted);font-size:11px">Phone</div><div id="upm-phone" style="font-weight:600"></div></div>
      <div><div style="color:var(--text-muted);font-size:11px">Joined</div><div id="upm-joined" style="font-weight:600"></div></div>
      <div><div style="color:var(--text-muted);font-size:11px">Activity</div><div id="upm-activity" style="font-weight:600"></div></div>
    </div>

    <div id="upm-owner-section" style="display:none;border-top:1px solid var(--border);padding-top:14px">
      <h4 style="margin:0 0 10px 0;font-size:14px;color:var(--primary)">Owner &amp; KYC Details</h4>
      <div id="upm-owner-meta" style="display:grid;grid-template-columns:1fr 1fr;gap:10px;font-size:13px;margin-bottom:12px"></div>
      <div id="upm-kyc-wrap"></div>
    </div>
  </div>
</div>

<!-- KYC Review Modal -->
<div class="modal-overlay" id="kyc-review-modal" onclick="if(event.target===this)this.classList.remove('open')">
  <div class="modal" style="max-width:600px">
    <button class="modal-close" onclick="document.getElementById('kyc-review-modal').classList.remove('open')">&times;</button>
    <h3 id="kyc-modal-title" style="margin:0 0 4px 0;color:var(--primary)">KYC Verification</h3>
    <div id="kyc-modal-type" style="font-size:13px;color:var(--text-muted);margin-bottom:14px"></div>
    <div id="kyc-modal-img-wrap" style="margin-bottom:18px;text-align:center;background:#f8fafc;border:1px solid var(--border);border-radius:10px;padding:10px"></div>
    <form method="POST" style="display:flex;gap:10px;justify-content:flex-end">
      <?= csrf_field() ?>
      <input type="hidden" name="user_id" id="kyc-modal-uid" value="">
      <button type="submit" name="action" value="reject_kyc" class="btn btn-danger" onclick="return confirm('Reject KYC for this owner?')">
        <i class="fas fa-times"></i> Reject
      </button>
      <button type="submit" name="action" value="verify_kyc" class="btn btn-success" onclick="return confirm('Approve KYC for this owner?')">
        <i class="fas fa-check"></i> Approve
      </button>
    </form>
  </div>
</div>

<script>
function openKycModal(uid, name, docType, url) {
  document.getElementById('kyc-modal-uid').value = uid;
  document.getElementById('kyc-modal-title').textContent = 'KYC Verification — ' + name;
  document.getElementById('kyc-modal-type').textContent = 'Document Type: ' + docType;
  const wrap = document.getElementById('kyc-modal-img-wrap');
  if (url) {
    wrap.innerHTML = `<img src="${url}" alt="KYC ID" style="max-width:100%;max-height:420px;object-fit:contain;border-radius:6px">`;
  } else {
    wrap.innerHTML = '<div style="padding:24px;color:var(--text-muted)">No document image available.</div>';
  }
  document.getElementById('kyc-review-modal').classList.add('open');
}

function openUserProfileModal(el) {
  const u = JSON.parse(el.dataset.user);
  document.getElementById('upm-avatar').textContent = (u.name || 'U').charAt(0).toUpperCase();
  document.getElementById('upm-name').textContent = u.name;
  document.getElementById('upm-role').textContent = u.role;

  const statusEl = document.getElementById('upm-status');
  statusEl.textContent = u.status;
  statusEl.className = 'badge ' + (u.status === 'Active' ? 'badge-success' : (u.status === 'Blocked' ? 'badge-danger' : 'badge-warning'));

  document.getElementById('upm-email').textContent = u.email;
  document.getElementById('upm-phone').textContent = u.phone;
  document.getElementById('upm-joined').textContent = u.joined;
  document.getElementById('upm-activity').textContent = u.activity;

  const ownerSec = document.getElementById('upm-owner-section');
  const ownerMeta = document.getElementById('upm-owner-meta');
  const kycWrap = document.getElementById('upm-kyc-wrap');

  if (u.role === 'Owner') {
    ownerSec.style.display = 'block';
    let metaHtml = `<div><div style="color:var(--text-muted);font-size:11px">KYC Status</div><div style="font-weight:600">${u.kyc_status}</div></div>`;
    if (u.kyc_type) metaHtml += `<div><div style="color:var(--text-muted);font-size:11px">Document Type</div><div style="font-weight:600">${u.kyc_type}</div></div>`;
    if (u.business_name) metaHtml += `<div><div style="color:var(--text-muted);font-size:11px">Business Name</div><div style="font-weight:600">${u.business_name}</div></div>`;
    if (u.property_address) metaHtml += `<div><div style="color:var(--text-muted);font-size:11px">Property Address</div><div style="font-weight:600">${u.property_address}</div></div>`;
    ownerMeta.innerHTML = metaHtml;

    if (u.kyc_url) {
      kycWrap.innerHTML = `
        <div style="color:var(--text-muted);font-size:11px;margin-bottom:6px">Uploaded KYC Government ID</div>
        <a href="${u.kyc_url}" target="_blank" title="Open full image">
          <img src="${u.kyc_url}" alt="KYC ID" style="width:100%;max-height:240px;object-fit:contain;border-radius:8px;border:1px solid var(--border);background:#f8fafc">
        </a>`;
    } else {
      kycWrap.innerHTML = '<div style="font-size:12px;color:var(--text-muted)">No KYC document uploaded.</div>';
    }
  } else {
    ownerSec.style.display = 'none';
  }

  document.getElementById('user-profile-modal').classList.add('open');
}
</script>
</body></html>
