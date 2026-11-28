<?php
// components/review-thread.php — Nested Review Replies & Voting Component
// Expected variable: $thread_review_id (int)
if (!isset($thread_review_id)) return;

$current_uid = current_user_id();
$is_user_logged = is_logged_in();

if (!$is_user_logged): ?>
  <div class="review-chat-locked" style="margin-top:14px;padding:12px 16px;background:var(--bg2);border-radius:8px;font-size:13px;color:var(--text-muted);display:flex;align-items:center;gap:10px">
    <i class="fas fa-lock" style="color:var(--accent);font-size:15px"></i>
    <span>Review discussion and owner replies are locked for guests. <a href="<?= BASE_URL ?>/login.php" style="color:var(--primary);font-weight:700;text-decoration:underline">Log in</a> to view and join the conversation.</span>
  </div>
<?php else: 
  // Fetch all replies for this review
  $rep_stmt = $pdo->prepare("
      SELECT rr.*, u.name AS user_name, u.role AS user_role, u.profile_photo,
             COALESCE(SUM(rv.vote), 0) AS score,
             MAX(CASE WHEN rv.user_id = ? THEN rv.vote ELSE 0 END) AS user_vote
      FROM review_replies rr
      JOIN users u ON u.id = rr.user_id
      LEFT JOIN review_reply_votes rv ON rr.id = rv.reply_id
      WHERE rr.review_id = ?
      GROUP BY rr.id, rr.review_id, rr.parent_id, rr.user_id, rr.reply_text, rr.created_at, u.name, u.role, u.profile_photo
      ORDER BY rr.created_at ASC
  ");
  $rep_stmt->execute([$current_uid, $thread_review_id]);
  $all_replies = $rep_stmt->fetchAll();

  // Group by parent_id
  $replies_by_parent = [];
  foreach ($all_replies as $r) {
      $pid = $r['parent_id'] ?: 0;
      $replies_by_parent[$pid][] = $r;
  }

  $reply_count = count($all_replies);
?>
<div class="review-thread-container" id="thread-<?= $thread_review_id ?>" style="margin-top:16px;padding-top:14px;border-top:1px solid var(--border)">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px">
    <span style="font-size:13px;font-weight:700;color:var(--primary);display:flex;align-items:center;gap:6px">
      <i class="fas fa-comments" style="color:var(--accent)"></i> Discussion & Replies (<?= $reply_count ?>)
    </span>
    <button type="button" class="btn btn-ghost btn-xs" onclick="toggleThread(<?= $thread_review_id ?>)" id="thread-toggle-btn-<?= $thread_review_id ?>" style="font-size:12px">
      <?= $reply_count > 0 ? 'Hide Discussion' : 'Reply' ?>
    </button>
  </div>

  <div class="review-thread-content" id="thread-content-<?= $thread_review_id ?>" style="display:block">
    <!-- List of nested replies -->
    <div class="replies-list" id="replies-list-<?= $thread_review_id ?>" style="display:flex;flex-direction:column;gap:12px">
      <?php
      if (!function_exists('render_review_replies_tree')) {
          function render_review_replies_tree($replies_by_parent, $parent_id = 0, $depth = 0) {
              if (empty($replies_by_parent[$parent_id])) return;
              foreach ($replies_by_parent[$parent_id] as $rep):
                  $role_label = 'Student';
                  $role_class = 'badge-secondary';
                  $role_icon = 'fa-user-graduate';
                  if ($rep['user_role'] === 'owner') {
                      $role_label = 'Owner';
                      $role_class = 'badge-accent';
                      $role_icon = 'fa-home';
                  } elseif ($rep['user_role'] === 'admin') {
                      $role_label = 'Admin';
                      $role_class = 'badge-primary';
                      $role_icon = 'fa-shield-alt';
                  }
                  $avatar_letter = strtoupper(substr($rep['user_name'], 0, 1));
                  $user_voted = (int)($rep['user_vote'] ?? 0);
                  $score = (int)($rep['score'] ?? 0);
                  $indent_style = $depth > 0 ? 'margin-left:' . min($depth * 22, 66) . 'px;border-left:2px solid var(--border);padding-left:12px;' : '';
      ?>
          <div class="reply-card" id="reply-<?= $rep['id'] ?>" style="<?= $indent_style ?>background:var(--card-bg);border:1px solid var(--border);border-radius:8px;padding:12px;margin-top:6px">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px">
              <div style="display:flex;align-items:center;gap:8px">
                <?php if (!empty($rep['profile_photo'])): ?>
                  <img src="<?= get_asset_url($rep['profile_photo']) ?>" alt="Avatar" style="width:28px;height:28px;border-radius:50%;object-fit:cover">
                <?php else: ?>
                  <div style="width:28px;height:28px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--accent));color:#fff;display:grid;place-items:center;font-weight:700;font-size:11px">
                    <?= $avatar_letter ?>
                  </div>
                <?php endif; ?>
                <div>
                  <span style="font-weight:700;font-size:13px;color:var(--text)"><?= htmlspecialchars($rep['user_name']) ?></span>
                  <span class="badge <?= $role_class ?>" style="font-size:10px;margin-left:4px;padding:2px 6px">
                    <i class="fas <?= $role_icon ?>"></i> <?= $role_label ?>
                  </span>
                </div>
              </div>
              <span style="font-size:11px;color:var(--text-muted)">
                <?= date('d M Y, h:i A', strtotime($rep['created_at'])) ?>
              </span>
            </div>

            <p style="font-size:13px;color:var(--text);line-height:1.6;margin:6px 0 10px 0;white-space:pre-line"><?= htmlspecialchars($rep['reply_text']) ?></p>

            <div style="display:flex;align-items:center;gap:12px;font-size:12px">
              <!-- Upvote / Downvote -->
              <div class="vote-group" style="display:inline-flex;align-items:center;background:var(--bg2);border-radius:20px;padding:2px 8px;gap:6px">
                <button type="button" class="vote-btn vote-up <?= $user_voted === 1 ? 'voted' : '' ?>" onclick="voteReply(<?= $rep['id'] ?>, 1)" title="Upvote" style="background:none;border:none;cursor:pointer;color:<?= $user_voted === 1 ? 'var(--success)' : 'var(--text-muted)' ?>;padding:2px">
                  <i class="fas fa-thumbs-up"></i>
                </button>
                <span id="score-<?= $rep['id'] ?>" style="font-weight:700;color:var(--primary);min-width:14px;text-align:center"><?= $score ?></span>
                <button type="button" class="vote-btn vote-down <?= $user_voted === -1 ? 'voted' : '' ?>" onclick="voteReply(<?= $rep['id'] ?>, -1)" title="Downvote" style="background:none;border:none;cursor:pointer;color:<?= $user_voted === -1 ? 'var(--danger)' : 'var(--text-muted)' ?>;padding:2px">
                  <i class="fas fa-thumbs-down"></i>
                </button>
              </div>

              <!-- Reply to this reply -->
              <button type="button" class="btn btn-ghost btn-xs" onclick="toggleSubReplyForm(<?= $rep['id'] ?>)" style="font-size:11px;padding:2px 6px">
                <i class="fas fa-reply"></i> Reply
              </button>
            </div>

            <!-- Nested reply form -->
            <div id="sub-reply-form-<?= $rep['id'] ?>" style="display:none;margin-top:10px;padding-top:10px;border-top:1px dashed var(--border)">
              <form onsubmit="submitReply(event, <?= $rep['review_id'] ?>, <?= $rep['id'] ?>)" style="display:flex;gap:8px">
                <input type="text" name="reply_text" class="form-control form-control-sm" placeholder="Write a reply to <?= htmlspecialchars($rep['user_name']) ?>..." required style="font-size:12px;padding:6px 10px">
                <button type="submit" class="btn btn-primary btn-sm" style="font-size:12px;white-space:nowrap">Reply</button>
                <button type="button" class="btn btn-ghost btn-sm" onclick="toggleSubReplyForm(<?= $rep['id'] ?>)" style="font-size:12px">Cancel</button>
              </form>
            </div>
          </div>
      <?php
                  render_review_replies_tree($replies_by_parent, $rep['id'], $depth + 1);
              endforeach;
          }
      }
      render_review_replies_tree($replies_by_parent, 0, 0);
      ?>
    </div>

    <!-- Main reply input box -->
    <div class="main-reply-box" style="margin-top:14px">
      <form onsubmit="submitReply(event, <?= $thread_review_id ?>, null)" style="display:flex;gap:8px;align-items:center">
        <input type="text" name="reply_text" class="form-control" placeholder="Write a reply or comment on this review..." required style="font-size:13px;border-radius:20px;padding:8px 16px">
        <button type="submit" class="btn btn-primary btn-sm" style="border-radius:20px;padding:8px 16px;white-space:nowrap">
          <i class="fas fa-paper-plane"></i> Reply
        </button>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>
