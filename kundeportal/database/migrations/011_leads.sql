-- Kør én gang efter migration 010. Eksisterende tabeller ændres ikke.
CREATE TABLE leads (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 source VARCHAR(80) NOT NULL,
 source_request_id CHAR(64) NULL UNIQUE,
 company_name VARCHAR(180) NOT NULL,
 contact_name VARCHAR(180) NOT NULL,
 email VARCHAR(254) NOT NULL,
 phone VARCHAR(50) NOT NULL DEFAULT '',
 profile VARCHAR(500) NOT NULL DEFAULT '',
 message TEXT NOT NULL,
 posts_per_month SMALLINT UNSIGNED NOT NULL,
 stories_per_month SMALLINT UNSIGNED NOT NULL,
 content_option ENUM('selv','maanedlig','tilkoeb') NOT NULL,
 estimated_price DECIMAL(12,2) NOT NULL,
 status ENUM('new','contacted','offer_sent','won','lost') NOT NULL DEFAULT 'new',
 internal_note TEXT NOT NULL,
 company_id BIGINT UNSIGNED NULL,
 consent_at DATETIME NOT NULL,
 status_changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 version INT UNSIGNED NOT NULL DEFAULT 1,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY (company_id) REFERENCES companies(id),
 INDEX idx_lead_status_date (status,created_at),
 INDEX idx_lead_retention (status,updated_at),
 INDEX idx_lead_email (email),
 CHECK (estimated_price >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE lead_status_log (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 lead_id BIGINT UNSIGNED NOT NULL,
 status ENUM('new','contacted','offer_sent','won','lost') NOT NULL,
 changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (lead_id) REFERENCES leads(id) ON DELETE CASCADE,
 INDEX idx_lead_history (lead_id,changed_at,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- En låst singleton-række serialiserer rate-kontrol og oprettelse i samme transaktion.
-- JSON indeholder kun tidspunkter og HMAC af mailadresser; kontrollen bruger seneste døgn.
CREATE TABLE lead_rate_limits (
 id TINYINT UNSIGNED PRIMARY KEY,
 requests_json JSON NOT NULL,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CHECK (id = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO lead_rate_limits (id,requests_json) VALUES (1,'[]');
