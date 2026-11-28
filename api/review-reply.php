<?php
// api/review-reply.php — Post a reply to a review or another reply
session_start();
header('Content-Type: application/json; charset=utf-8');

require_once '../config/config.php';
require_once '../includes/db.php';
require_once '../includes/auth_check.php';
require_once '../includes/helpers.php';

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please log in to participate in the review discussion.']);
    exit;
}

$is_ajax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') 
    || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')
    || str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json');

$input = [];
if (str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
    $input = json_decode(file_get_contents('php://input'), true) ?: [];
} else {
    $input = $_POST;
}

$csrf = $input['csrf'] ?? $input['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrf)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid or expired CSRF token. Please refresh the page.']);
    exit;
}

$review_id = (int)($input['review_id'] ?? 0);
$parent_id = !empty($input['parent_id']) ? (int)$input['parent_id'] : null;
$reply_text = trim($input['reply_text'] ?? '');
$user_id = current_user_id();

if (!$review_id || empty($reply_text)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Reply text cannot be empty.']);
    exit;
}

if (strlen($reply_text) > 2000) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Reply is too long (maximum 2,000 characters).']);
    exit;
}

// Verify that review exists
$rev_stmt = $pdo->prepare("SELECT id, pg_id FROM reviews WHERE id = ?");
$rev_stmt->execute([$review_id]);
$review = $rev_stmt->fetch();
if (!$review) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Review not found.']);
    exit;
}

// Verify parent reply if provided
if ($parent_id !== null) {
    $p_stmt = $pdo->prepare("SELECT id FROM review_replies WHERE id = ? AND review_id = ?");
    $p_stmt->execute([$parent_id, $review_id]);
    if (!$p_stmt->fetch()) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid parent reply thread.']);
        exit;
    }
}

// Insert reply
$ins_stmt = $pdo->prepare("
    INSERT INTO review_replies (review_id, parent_id, user_id, reply_text, created_at)
    VALUES (?, ?, ?, ?, NOW())
");
$ins_stmt->execute([$review_id, $parent_id, $user_id, $reply_text]);
$reply_id = (int)$pdo->lastInsertId();

// Fetch created reply with user details for immediate display
$u_stmt = $pdo->prepare("
    SELECT rr.*, u.name, u.role, u.profile_photo 
    FROM review_replies rr
    JOIN users u ON u.id = rr.user_id
    WHERE rr.id = ?
");
$u_stmt->execute([$reply_id]);
$new_reply = $u_stmt->fetch();

echo json_encode([
    'success' => true,
    'message' => 'Reply posted successfully.',
    'reply' => [
        'id' => $new_reply['id'],
        'review_id' => $new_reply['review_id'],
        'parent_id' => $new_reply['parent_id'],
        'reply_text' => htmlspecialchars($new_reply['reply_text']),
        'created_at' => date('d M Y, h:i A', strtotime($new_reply['created_at'])),
        'user_name' => htmlspecialchars($new_reply['name']),
        'user_role' => $new_reply['role'],
        'profile_photo' => $new_reply['profile_photo'] ? get_asset_url($new_reply['profile_photo']) : null,
        'avatar_letter' => strtoupper(substr($new_reply['name'], 0, 1)),
        'score' => 0,
        'user_vote' => 0
    ]
]);
exit;
