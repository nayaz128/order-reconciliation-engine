CREATE TABLE IF NOT EXISTS orders (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    external_order_ref VARCHAR(100) NOT NULL UNIQUE,
    currency CHAR(3) NOT NULL,
    total_amount DECIMAL(12, 2) NOT NULL,
    status VARCHAR(32) NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_orders_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS payment_transactions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id BIGINT UNSIGNED NOT NULL,
    gateway_name VARCHAR(50) NOT NULL,
    gateway_tx_ref VARCHAR(120) NOT NULL,
    event_type VARCHAR(50) NOT NULL,
    amount DECIMAL(12, 2) NOT NULL,
    status VARCHAR(32) NOT NULL,
    payload_json JSON NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_tx_order FOREIGN KEY (order_id) REFERENCES orders(id),
    INDEX idx_tx_order_id (order_id),
    INDEX idx_tx_gateway_ref (gateway_name, gateway_tx_ref)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS idempotency_keys (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    idempotency_key VARCHAR(128) NOT NULL UNIQUE,
    endpoint VARCHAR(120) NOT NULL,
    request_hash CHAR(64) NOT NULL,
    response_code SMALLINT UNSIGNED NOT NULL,
    response_body JSON NOT NULL,
    expires_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_idempotency_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS reconciliation_runs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    gateway_name VARCHAR(50) NOT NULL,
    batch_date DATE NOT NULL,
    status VARCHAR(32) NOT NULL DEFAULT 'running',
    total_checked INT UNSIGNED NOT NULL DEFAULT 0,
    mismatch_count INT UNSIGNED NOT NULL DEFAULT 0,
    started_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    finished_at TIMESTAMP NULL,
    INDEX idx_recon_gateway_date (gateway_name, batch_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS reconciliation_discrepancies (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    run_id BIGINT UNSIGNED NOT NULL,
    order_id BIGINT UNSIGNED NULL,
    gateway_tx_ref VARCHAR(120) NOT NULL,
    discrepancy_type VARCHAR(40) NOT NULL,
    expected_amount DECIMAL(12, 2) NULL,
    actual_amount DECIMAL(12, 2) NULL,
    details_json JSON NULL,
    resolved_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_disc_run FOREIGN KEY (run_id) REFERENCES reconciliation_runs(id),
    CONSTRAINT fk_disc_order FOREIGN KEY (order_id) REFERENCES orders(id),
    INDEX idx_disc_run_type (run_id, discrepancy_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
