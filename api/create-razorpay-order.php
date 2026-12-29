<?php
// api/create-razorpay-order.php — Create Razorpay Order for a Pending Booking
session_start();
require_once '../config/config.php';
require_once '../includes/db.php';
require_once '../includes/auth_check.php';
require_once '../includes/helpers.php';
require_once '../includes/payment_gateway.php';

header('Content-Type: application/json');

if (!is_logged_in() || current_role() !== 'student') {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$bookingId = (int)($data['booking_id'] ?? 0);
$userId = (int)$_SESSION['user_id'];

if (!$bookingId) {
    echo json_encode(['error' => 'Invalid booking ID.']);
    exit;
}

$stmt = $pdo->prepare("
    SELECT b.id, b.student_id, b.total_amount, b.advance_paid, b.status,
           rt.security_deposit, p.title AS pg_title,
           u.name AS user_name, u.email AS user_email, u.phone AS user_phone
    FROM bookings b
    JOIN room_types rt ON rt.id = b.room_type_id
    JOIN pg_listings p ON p.id = b.pg_id
    JOIN users u ON u.id = b.student_id
    WHERE b.id = ? AND b.student_id = ?
");
$stmt->execute([$bookingId, $userId]);
$booking = $stmt->fetch();

if (!$booking) {
    echo json_encode(['error' => 'Booking not found.']);
    exit;
}

if ($booking['status'] !== 'pending') {
    echo json_encode(['error' => 'Only pending bookings can be paid.']);
    exit;
}

// Prevent duplicate payment if already paid
$paidCheck = $pdo->prepare("SELECT id FROM payments WHERE booking_id = ? AND status = 'success'");
$paidCheck->execute([$bookingId]);
if ($paidCheck->fetch()) {
    echo json_encode(['error' => 'This booking is already paid.']);
    exit;
}

// Always compute amount from DB (security_deposit or total_amount)
$amountRupees = (int)($booking['security_deposit'] > 0 ? $booking['security_deposit'] : $booking['total_amount']);
if ($amountRupees <= 0) {
    echo json_encode(['error' => 'Invalid payable amount.']);
    exit;
}

$order = create_razorpay_order($amountRupees, 'booking_' . $bookingId . '_' . time(), $booking['pg_title']);
if (!$order || empty($order['id'])) {
    echo json_encode(['error' => 'Failed to create Razorpay order. Check your Razorpay Test API keys.']);
    exit;
}

$split = calculate_commission_split((float)$amountRupees);

$pdo->prepare("
    INSERT INTO payments (booking_id, payer_id, gateway_order_id, amount, commission_rate, commission_amount, owner_share, status, payout_status, method)
    VALUES (?, ?, ?, ?, ?, ?, ?, 'initiated', 'pending', 'razorpay')
")->execute([
    $bookingId,
    $userId,
    $order['id'],
    $amountRupees,
    $split['rate'],
    $split['commission_amount'],
    $split['owner_share'],
]);

echo json_encode([
    'success'    => true,
    'order_id'   => $order['id'],
    'amount'     => $order['amount'],
    'key_id'     => RAZORPAY_KEY_ID,
    'pg_title'   => $booking['pg_title'],
    'user_name'  => $booking['user_name'],
    'user_email' => $booking['user_email'],
    'user_phone' => $booking['user_phone'] ?? '',
]);
