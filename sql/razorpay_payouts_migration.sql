-- ============================================================
-- MUJSTAYS — Razorpay & Manual Owner Payouts Migration
-- Safe to run multiple times in phpMyAdmin / MySQL 8+
-- ============================================================

-- 1. Extend `payments` table for commission, payout status, refunds & failures
ALTER TABLE payments
    ADD COLUMN IF NOT EXISTS commission_rate DECIMAL(5,2) NOT NULL DEFAULT 5.00 AFTER amount,
    ADD COLUMN IF NOT EXISTS commission_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER commission_rate,
    ADD COLUMN IF NOT EXISTS owner_share DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER commission_amount,
    ADD COLUMN IF NOT EXISTS payout_status ENUM('pending','paid','not_applicable') NOT NULL DEFAULT 'pending' AFTER status,
    ADD COLUMN IF NOT EXISTS refund_id VARCHAR(100) NULL AFTER paid_at,
    ADD COLUMN IF NOT EXISTS refund_amount DECIMAL(10,2) NULL AFTER refund_id,
    ADD COLUMN IF NOT EXISTS refunded_at DATETIME NULL AFTER refund_amount,
    ADD COLUMN IF NOT EXISTS failure_reason VARCHAR(255) NULL AFTER refunded_at;

-- 2. Create `owner_payouts` table (1-to-1 with successful payment_id to prevent duplicates)
CREATE TABLE IF NOT EXISTS owner_payouts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    owner_id INT NOT NULL,
    payment_id INT NOT NULL,
    booking_id INT NOT NULL,
    gross_amount DECIMAL(10,2) NOT NULL,
    commission_rate DECIMAL(5,2) NOT NULL,
    commission_amount DECIMAL(10,2) NOT NULL,
    net_amount DECIMAL(10,2) NOT NULL,
    status ENUM('pending','paid','cancelled') NOT NULL DEFAULT 'pending',
    transaction_ref VARCHAR(150) NULL,
    payout_date DATE NULL,
    notes TEXT NULL,
    processed_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_payment_payout (payment_id),
    INDEX idx_owner_status (owner_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Create `razorpay_webhooks` table for idempotent webhook processing
CREATE TABLE IF NOT EXISTS razorpay_webhooks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    event_id VARCHAR(120) NOT NULL,
    event_type VARCHAR(100) NOT NULL,
    payload_hash CHAR(64) NOT NULL,
    processed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_event_id (event_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
