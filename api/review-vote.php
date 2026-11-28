<?php
// api/review-vote.php — Upvote / Downvote a review reply
session_start();
header('Content-Type: application/json; charset=utf-8');

require_once '../config/config.php';
require_once '../includes/db.php';
require_once '../includes/auth_check.php';
require_once '../includes/helpers.php';

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please log in to vote on replies.']);
    exit;
}

$input = [];
if (str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
    $input = json_decode(file_get_contents('php://input'), true) ?: [];
} else {
    $input = $_POST;
}

$csrf = $input['csrf'] ?? $input['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrf)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid or expired CSRF token. Please refresh.']);
    exit;
}

$reply_id = (int)($input['reply_id'] ?? 0);
$vote_val = (int)($input['vote'] ?? 0);
$user_id = current_user_id();

if (!$reply_id || !in_array($vote_val, [1, -1], true)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid vote value.']);
    exit;
}

// Verify reply exists
$check = $pdo->prepare("SELECT id FROM review_replies WHERE id = ?");
$check->execute([$reply_id]);
if (!$check->fetch()) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Reply not found.']);
    exit;
}

// Check current vote
$curr_stmt = $pdo->prepare("SELECT vote FROM review_reply_votes WHERE reply_id = ? AND user_id = ?");
$curr_stmt->execute([$reply_id, $user_id]);
$existing = $curr_stmt->fetch();

$new_user_vote = 0;
if ($existing) {
    if ((int)$existing['vote'] === $vote_val) {
        // Toggle off
        $del = $pdo->prepare("DELETE FROM review_reply_votes WHERE reply_id = ? AND user_id = ?");
        $del->execute([$reply_id, $user_id]);
        $new_user_vote = 0;
    } else {
        // Change vote
        $upd = $pdo->prepare("UPDATE review_reply_votes SET vote = ?, created_at = NOW() WHERE reply_id = ? AND user_id = ?");
        $upd->execute([$vote_val, $reply_id, $user_id]);
        $new_user_vote = $vote_val;
    }
} else {
    // New vote
    $ins = $pdo->prepare("INSERT INTO review_reply_votes (reply_id, user_id, vote, created_at) VALUES (?, ?, ?, NOW())");
    $ins->execute([$reply_id, $user_id, $vote_val]);
    $new_user_vote = $vote_val;
}

// Calculate new total score
$score_stmt = $pdo->prepare("SELECT COALESCE(SUM(vote), 0) AS total_score FROM review_reply_votes WHERE reply_id = ?");
$score_stmt->execute([$reply_id]);
$score = (int)$score_stmt->fetchColumn();

echo json_encode([
    'success' => true,
    'reply_id' => $reply_id,
    'score' => $score,
    'user_vote' => $new_user_vote
]);
exit;
