<?php
// includes/payment_gateway.php — Razorpay Integration & Commission Helpers

require_once __DIR__ . '/../config/config.php';

/**
 * Create a Razorpay order for a booking.
 * Returns decoded order array on success, false on failure.
 */
function create_razorpay_order(int $amount_rupees, string $receipt, string $notes_pg = ''): array|false {
    $url     = 'https://api.razorpay.com/v1/orders';
    $payload = json_encode([
        'amount'          => $amount_rupees * 100, // INR paise
        'currency'        => 'INR',
        'receipt'         => $receipt,
        'notes'           => ['pg_name' => $notes_pg],
        'payment_capture' => 1,
    ]);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_USERPWD        => RAZORPAY_KEY_ID . ':' . RAZORPAY_KEY_SECRET,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_TIMEOUT        => 20,
    ]);
    $response  = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code !== 200) {
        error_log('Razorpay Order Error: ' . $response);
        return false;
    }

    return json_decode($response, true);
}

/**
 * Verify Razorpay payment signature.
 */
function verify_razorpay_payment(string $order_id, string $payment_id, string $signature): bool {
    $expected = hash_hmac('sha256', $order_id . '|' . $payment_id, RAZORPAY_KEY_SECRET);
    return hash_equals($expected, $signature);
}

/**
 * Alias for verify_razorpay_payment.
 */
function verify_razorpay_signature(string $order_id, string $payment_id, string $signature): bool {
    return verify_razorpay_payment($order_id, $payment_id, $signature);
}

/**
 * Verify Razorpay webhook signature using raw request body.
 */
function verify_razorpay_webhook_signature(string $raw_body, string $signature): bool {
    if ($signature === '' || RAZORPAY_WEBHOOK_SECRET === '') {
        return false;
    }
    $expected = hash_hmac('sha256', $raw_body, RAZORPAY_WEBHOOK_SECRET);
    return hash_equals($expected, $signature);
}

/**
 * Initiate a full or partial refund via Razorpay API.
 */
function create_razorpay_refund(string $payment_id, ?int $amount_rupees = null): array|false {
    $url     = 'https://api.razorpay.com/v1/payments/' . urlencode($payment_id) . '/refund';
    $payload = $amount_rupees !== null ? json_encode(['amount' => $amount_rupees * 100]) : '{}';

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_USERPWD        => RAZORPAY_KEY_ID . ':' . RAZORPAY_KEY_SECRET,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_TIMEOUT        => 20,
    ]);
    $response  = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code < 200 || $http_code >= 300) {
        error_log('Razorpay Refund Error: ' . $response);
        return false;
    }

    return json_decode($response, true);
}

/**
 * Calculate platform commission and owner share from gross amount.
 */
function calculate_commission_split(float $amount, ?float $rate = null): array {
    $rate = $rate ?? (float)(defined('COMMISSION_RATE') ? COMMISSION_RATE : 5);
    $commission = round(($amount * $rate) / 100, 2);
    $ownerShare = round($amount - $commission, 2);

    return [
        'rate'              => $rate,
        'commission_amount' => $commission,
        'owner_share'       => $ownerShare,
    ];
}

/**
 * Idempotently mark a payment as successful, confirm booking, and create pending owner payout.
 */
function record_successful_payment(PDO $pdo, array $paymentRow, string $gatewayPaymentId): bool {
    $pdo->beginTransaction();
    try {
        // Lock payment row to prevent duplicate processing
        $lock = $pdo->prepare("SELECT id, booking_id, amount, status FROM payments WHERE id = ? FOR UPDATE");
        $lock->execute([$paymentRow['id']]);
        $locked = $lock->fetch();

        if (!$locked || $locked['status'] === 'success') {
            $pdo->rollBack();
            return false;
        }

        $split = calculate_commission_split((float)$locked['amount']);

        $pdo->prepare("
            UPDATE payments
            SET status = 'success',
                payout_status = 'pending',
                gateway_payment_id = ?,
                commission_rate = ?,
                commission_amount = ?,
                owner_share = ?,
                paid_at = NOW()
            WHERE id = ?
        ")->execute([
            $gatewayPaymentId,
            $split['rate'],
            $split['commission_amount'],
            $split['owner_share'],
            $locked['id'],
        ]);

        // Confirm booking
        $pdo->prepare("UPDATE bookings SET advance_paid = ?, status = 'confirmed' WHERE id = ?")
            ->execute([$locked['amount'], $locked['booking_id']]);

        // Fetch owner_id for payout record
        $bStmt = $pdo->prepare("SELECT owner_id FROM bookings WHERE id = ?");
        $bStmt->execute([$locked['booking_id']]);
        $ownerId = (int)$bStmt->fetchColumn();

        if ($ownerId > 0) {
            // INSERT IGNORE prevents duplicate payout records via UNIQUE(payment_id)
            $pdo->prepare("
                INSERT IGNORE INTO owner_payouts
                    (owner_id, payment_id, booking_id, gross_amount, commission_rate, commission_amount, net_amount, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')
            ")->execute([
                $ownerId,
                $locked['id'],
                $locked['booking_id'],
                $locked['amount'],
                $split['rate'],
                $split['commission_amount'],
                $split['owner_share'],
            ]);
        }

        $pdo->commit();
        return true;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}
