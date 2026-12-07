-- Jalankan sekali di database DPK sebelum menu CS Call digunakan.
-- Jika telpon_nasabah sudah ada, cocokkan kolom no_rekening dan no_telp
-- sebelum deployment; CREATE IF NOT EXISTS tidak mengubah tabel yang sudah ada.
CREATE TABLE IF NOT EXISTS telpon_nasabah (
    no_rekening VARCHAR(32) NOT NULL,
    no_telp VARCHAR(30) NOT NULL,
    updated_by VARCHAR(32) NOT NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (no_rekening)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cs_call_phone_status (
    no_rekening VARCHAR(32) NOT NULL,
    contact_status ENUM('CONTACTABLE', 'INACTIVE', 'WRONG', 'NO_PHONE', 'UNREACHABLE') NOT NULL DEFAULT 'CONTACTABLE',
    updated_by VARCHAR(32) NOT NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (no_rekening)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cs_call_case (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    no_rekening VARCHAR(32) NOT NULL,
    closing_date DATE NOT NULL,
    created_by VARCHAR(32) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_cs_call_cycle (no_rekening, closing_date),
    KEY idx_cs_call_closing (closing_date, no_rekening)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cs_call_attempt (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    case_id BIGINT UNSIGNED NOT NULL,
    employee_id VARCHAR(32) NOT NULL,
    outcome ENUM('NC', 'PTP') NOT NULL,
    promise_date DATE NULL,
    promise_amount DECIMAL(18,2) NULL,
    promise_interest DECIMAL(18,2) NULL,
    promise_principal DECIMAL(18,2) NULL,
    paid_before_promise DECIMAL(18,2) NOT NULL DEFAULT 0,
    note VARCHAR(500) NULL,
    attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_cs_call_attempt_case (case_id, id),
    KEY idx_cs_call_attempt_case_date (case_id, attempted_at),
    KEY idx_cs_call_attempt_promise (promise_date, outcome),
    CONSTRAINT fk_cs_call_attempt_case FOREIGN KEY (case_id)
        REFERENCES cs_call_case (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cs_call_attempt_evidence (
    attempt_id BIGINT UNSIGNED NOT NULL,
    mime_type ENUM('image/png', 'image/jpeg', 'image/webp') NOT NULL,
    image_data MEDIUMBLOB NOT NULL,
    image_size INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (attempt_id),
    CONSTRAINT fk_cs_call_evidence_attempt FOREIGN KEY (attempt_id)
        REFERENCES cs_call_attempt (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
