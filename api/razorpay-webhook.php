<?php
// api/razorpay-webhook.php — Idempotent Razorpay Webhook Handler
require_once '../config/config.php';
require_once '../includes/db.php';
require_once '../includes/payment_gateway.php';

header('Content-Type: application/json');

$rawBody   = file_get_contents('php://input');
$signature = $_SERVER['HTTP_X_RAZORPAY_SIGNATURE'] ?? '';

if (!verify_razorpay_webhook_signature($rawBody, $signature)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid webhook signature']);
    exit;
}

$payload   = json_decode($rawBody, true);
$eventType = $payload['event'] ?? '';
$eventId   = $_SERVER['HTTP_X_RAZORPAY_EVENT_ID'] ?? hash('sha256', $rawBody);

try {
    // Idempotency check
    $dupCheck = $pdo->prepare("SELECT id FROM razorpay_webhooks WHERE event_id = ?");
    $dupCheck->execute([$eventId]);
    if ($dupCheck->fetch()) {
        http_response_code(200);
        echo json_encode(['status' => 'already_processed']);
        exit;
    }

    $pdo->prepare("INSERT INTO razorpay_webhooks (event_id, event_type, payload_hash) VALUES (?, ?, ?)")
        ->execute([$eventId, $eventType, hash('sha256', $rawBody)]);

    if ($eventType === 'payment.captured') {
        $entity  = $payload['payload']['payment']['entity'] ?? [];
        $orderId = $entity['order_id'] ?? '';
        $payId   = $entity['id'] ?? '';

        if ($orderId && $payId) {
            $stmt = $pdo->prepare("SELECT id, booking_id, amount, status FROM payments WHERE gateway_order_id = ?");
            $stmt->execute([$orderId]);
            $p = $stmt->fetch();
            if ($p && $p['status'] !== 'success') {
                record_successful_payment($pdo, $p, $payId);
            }
        }
    } elseif ($eventType === 'payment.failed') {
        $entity  = $payload['payload']['payment']['entity'] ?? [];
        $orderId = $entity['order_id'] ?? '';
        $reason  = $entity['error_description'] ?? ($entity['error_reason'] ?? 'Payment failed');

        if ($orderId) {
            $pdo->prepare("
                UPDATE payments
                SET status = 'failed', payout_status = 'not_applicable', failure_reason = ?
                WHERE gateway_order_id = ? AND status = 'initiated'
            ")->execute([substr($reason, 0, 250), $orderId]);
        }
    } elseif ($eventType === 'refund.processed') {
        $entity   = $payload['payload']['refund']['entity'] ?? [];
        $payId    = $entity['payment_id'] ?? '';
        $refundId = $entity['id'] ?? '';
        $amount   = isset($entity['amount']) ? ((float)$entity['amount'] / 100) : null;

        if ($payId && $refundId) {
            $pdo->prepare("
                UPDATE payments
                SET status = 'refunded', payout_status = 'not_applicable', refund_id = ?, refund_amount = ?, refunded_at = NOW()
                WHERE gateway_payment_id = ? AND status = 'success'
            ")->execute([$refundId, $amount, $payId]);

            $pdo->prepare("
                UPDATE owner_payouts op
                JOIN payments p ON op.payment_id = p.id
                SET op.status = 'cancelled', op.notes = CONCAT(COALESCE(op.notes, ''), ' [Cancelled due to refund]')
                WHERE p.gateway_payment_id = ? AND op.status = 'pending'
            ")->execute([$payId]);
        }
    }

    http_response_code(200);
    echo json_encode(['status' => 'ok']);
} catch (Throwable $e) {
    error_log('Razorpay Webhook Error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Webhook processing error']);
}
