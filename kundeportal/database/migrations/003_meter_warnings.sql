-- Fase 3: importér i den eksisterende portal-database. Bevarer alle data.
SET NAMES utf8mb4;
CREATE TABLE IF NOT EXISTS meter_warnings (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 meter_id BIGINT UNSIGNED NOT NULL, company_id BIGINT UNSIGNED NOT NULL,
 period_key VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 client_sent_at DATETIME NULL, admin_sent_at DATETIME NULL, last_attempt_at DATETIME NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_meter_warning_period (meter_id, period_key),
 FOREIGN KEY (meter_id, company_id) REFERENCES meters(id, company_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
