-- FØRSTE LIVE-INSTALLATION: MariaDB 10.6+ / PHP 8.1+. Importér kun i en tom database.
-- Komplet schema til og med migration 013. Ingen kunder, brugere, opslag eller testdata.
-- Kun teknisk initialisering: migrationer og den tomme rate-limit-række.
-- Alle tidspunkter gemmes i UTC. Visning bruger Europe/Copenhagen.
SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE companies (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 contact_name VARCHAR(180) NOT NULL DEFAULT '', contact_phone VARCHAR(50) NOT NULL DEFAULT '',
 internal_note TEXT NULL, contract_stored_name VARCHAR(80) NULL, contract_original_name VARCHAR(255) NULL, contract_size BIGINT UNSIGNED NULL,
 color CHAR(7) NOT NULL DEFAULT '#A65D3B',
 name VARCHAR(180) NOT NULL, cvr VARCHAR(20) NULL, contact_email VARCHAR(254) NOT NULL,
 approval_enabled BOOLEAN NOT NULL DEFAULT 0,
 auto_approve_hours SMALLINT UNSIGNED NULL DEFAULT 48,
 active BOOLEAN NOT NULL DEFAULT 1,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CHECK (auto_approve_hours IS NULL OR auto_approve_hours > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE users (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NULL,
 role ENUM('admin','client') NOT NULL, name VARCHAR(180) NOT NULL,
 email VARCHAR(254) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL,
 active BOOLEAN NOT NULL DEFAULT 1, must_change_password BOOLEAN NOT NULL DEFAULT 1,
 session_version INT UNSIGNED NOT NULL DEFAULT 1,
 last_login_at DATETIME NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY (company_id) REFERENCES companies(id),
 CHECK ((role = 'admin' AND company_id IS NULL) OR (role = 'client' AND company_id IS NOT NULL)),
 INDEX idx_users_company (company_id, active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE login_attempts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, email VARCHAR(254) NOT NULL,
 ip VARCHAR(45) NOT NULL, attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_attempt_email (email, attempted_at), INDEX idx_attempt_ip (ip, attempted_at),
 INDEX idx_attempt_cleanup (attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE password_resets (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL,
 token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
 expires_at DATETIME NOT NULL, used_at DATETIME NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 INDEX idx_resets_user (user_id, created_at), INDEX idx_resets_expiry (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE company_modules (
 company_id BIGINT UNSIGNED NOT NULL,
 module ENUM('agreement','contact','brand','content_plan','content','analytics') NOT NULL,
 enabled BOOLEAN NOT NULL DEFAULT 1,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY (company_id, module),
 FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE agreements (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL UNIQUE,
 title VARCHAR(180) NOT NULL, description TEXT NOT NULL, task_overview TEXT NOT NULL,
 terms_text TEXT NOT NULL, latest_invoice_url VARCHAR(2048) NULL, latest_invoice_label VARCHAR(180) NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY (company_id) REFERENCES companies(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE meters (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL,
 name VARCHAR(180) NOT NULL, unit VARCHAR(50) NOT NULL, quantity DECIMAL(12,2) NOT NULL,
 period ENUM('monthly','until_used') NOT NULL, rate DECIMAL(12,2) NULL,
 source ENUM('manual','posts','stories') NOT NULL DEFAULT 'manual',
 warn_percent TINYINT UNSIGNED NOT NULL DEFAULT 80, warned_at DATETIME NULL,
 sort_order INT NOT NULL DEFAULT 0, active BOOLEAN NOT NULL DEFAULT 1,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY (company_id) REFERENCES companies(id),
 UNIQUE KEY uq_meter_company (id, company_id), INDEX idx_meter_active (company_id, active, sort_order),
 CHECK (quantity > 0), CHECK (rate IS NULL OR rate >= 0), CHECK (warn_percent BETWEEN 1 AND 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE time_entries (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, meter_id BIGINT UNSIGNED NOT NULL,
 entry_date DATE NOT NULL, description TEXT NOT NULL, amount DECIMAL(12,2) NOT NULL,
 created_by BIGINT UNSIGNED NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY (meter_id) REFERENCES meters(id), FOREIGN KEY (created_by) REFERENCES users(id),
 INDEX idx_entry_period (meter_id, entry_date), CHECK (amount > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE brand_files (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 company_id BIGINT UNSIGNED NOT NULL,
 original_name VARCHAR(255) NOT NULL, stored_name VARCHAR(100) NOT NULL,
 mime VARCHAR(100) NOT NULL, size BIGINT UNSIGNED NOT NULL,
 source_file_id BIGINT UNSIGNED NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_brand_file_company (id,company_id), UNIQUE KEY uq_brand_source (source_file_id),
 FOREIGN KEY (company_id) REFERENCES companies(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE brand_colors (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL,
 name VARCHAR(180) NOT NULL, color CHAR(7) NOT NULL, CHECK (color REGEXP '^#[0-9A-F]{6}$'),
 sort_order INT NOT NULL DEFAULT 0,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY (company_id) REFERENCES companies(id),
 INDEX idx_brand_colors_order (company_id,sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE brand_fonts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL,
 name VARCHAR(180) NOT NULL, description TEXT NOT NULL, google_family VARCHAR(100) NOT NULL DEFAULT '',
 sort_order INT NOT NULL DEFAULT 0,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY (company_id) REFERENCES companies(id),
 INDEX idx_brand_fonts_order (company_id,sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE moodboard_images (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL,
 name VARCHAR(180) NOT NULL, file_id BIGINT UNSIGNED NOT NULL,
 sort_order INT NOT NULL DEFAULT 0,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY (company_id) REFERENCES companies(id),
 FOREIGN KEY (file_id,company_id) REFERENCES brand_files(id,company_id),
 INDEX idx_moodboard_images_order (company_id,sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE competitors (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL,
 name VARCHAR(180) NOT NULL, description TEXT NOT NULL, strengths TEXT NOT NULL, weaknesses TEXT NOT NULL, url VARCHAR(2000) NOT NULL DEFAULT '', featured TINYINT(1) NOT NULL DEFAULT 0,
 sort_order INT NOT NULL DEFAULT 0,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY (company_id) REFERENCES companies(id),
 INDEX idx_competitors_order (company_id,sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE brand_materials (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL,
 name VARCHAR(180) NOT NULL, description TEXT NOT NULL, url VARCHAR(2000) NOT NULL DEFAULT '', file_id BIGINT UNSIGNED NULL,
 sort_order INT NOT NULL DEFAULT 0,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY (company_id) REFERENCES companies(id),
 FOREIGN KEY (file_id,company_id) REFERENCES brand_files(id,company_id),
 INDEX idx_brand_materials_order (company_id,sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE brand_profiles (
 company_id BIGINT UNSIGNED PRIMARY KEY,
 version INT UNSIGNED NOT NULL DEFAULT 1,
 visual_intro TEXT NOT NULL DEFAULT '', audience_details TEXT NOT NULL DEFAULT '',
 brand_analysis TEXT NOT NULL, competitor_analysis TEXT NOT NULL, target_audience TEXT NOT NULL,
 tone_of_voice TEXT NOT NULL, dos TEXT NOT NULL, donts TEXT NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY (company_id) REFERENCES companies(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE personas (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL,
 name VARCHAR(180) NOT NULL, description TEXT NOT NULL, sort_order INT NOT NULL DEFAULT 0,
 details TEXT NOT NULL DEFAULT '', file_id BIGINT UNSIGNED NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY (file_id,company_id) REFERENCES brand_files(id,company_id),
 FOREIGN KEY (company_id) REFERENCES companies(id), INDEX idx_persona_order (company_id, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pillars (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL,
 name VARCHAR(180) NOT NULL, description TEXT NOT NULL, color CHAR(7) NOT NULL,
 examples TEXT NOT NULL DEFAULT '',
 sort_order INT NOT NULL DEFAULT 0,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY (company_id) REFERENCES companies(id), UNIQUE KEY uq_pillar_company (id, company_id),
 INDEX idx_pillar_order (company_id, sort_order), CHECK (color REGEXP '^#[0-9A-Fa-f]{6}$')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE hashtag_sets (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL,
 pillar_id BIGINT UNSIGNED NULL, name VARCHAR(180) NOT NULL, hashtags TEXT NOT NULL,
 description TEXT NOT NULL DEFAULT '', sort_order INT NOT NULL DEFAULT 0,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY (company_id) REFERENCES companies(id),
 FOREIGN KEY (pillar_id, company_id) REFERENCES pillars(id, company_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE shoot_plans (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL,
 title VARCHAR(180) NOT NULL, shoot_date DATETIME NULL, location VARCHAR(255) NULL,
 description TEXT NOT NULL, checklist TEXT NOT NULL, status ENUM('draft','shared','done') NOT NULL DEFAULT 'draft',
 version INT UNSIGNED NOT NULL DEFAULT 1,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY (company_id) REFERENCES companies(id), UNIQUE KEY uq_shoot_company (id, company_id),
 INDEX idx_shoot_date (company_id, shoot_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE folders (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL,
 name VARCHAR(180) NOT NULL, drive_url VARCHAR(2048) NULL, image_stored_name VARCHAR(80) NULL, image_mime VARCHAR(100) NULL, image_size BIGINT UNSIGNED NULL,
 shared BOOLEAN NOT NULL DEFAULT 0, version INT UNSIGNED NOT NULL DEFAULT 1,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY (company_id) REFERENCES companies(id), UNIQUE KEY uq_folder_company (id, company_id),
 INDEX idx_folder_name (company_id, name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE files (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL,
 folder_id BIGINT UNSIGNED NULL, original_name VARCHAR(255) NOT NULL,
 stored_name VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 mime VARCHAR(100) NOT NULL, size BIGINT UNSIGNED NOT NULL, uploaded_by BIGINT UNSIGNED NOT NULL,
 client_visible BOOLEAN NOT NULL DEFAULT 0,
 purpose ENUM('content','post','message') NOT NULL DEFAULT 'content',
 is_brand_asset BOOLEAN NOT NULL DEFAULT 0,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY (company_id) REFERENCES companies(id),
 FOREIGN KEY (folder_id, company_id) REFERENCES folders(id, company_id),
 FOREIGN KEY (uploaded_by) REFERENCES users(id), UNIQUE KEY uq_file_company (id, company_id),
 UNIQUE KEY uq_stored_name (company_id, stored_name), INDEX idx_brand_asset (company_id, is_brand_asset)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE posts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL,
 title VARCHAR(180) NOT NULL, pillar_id BIGINT UNSIGNED NULL,
 type ENUM('post','carousel','reel','long_reel','story') NOT NULL,
 publish_at DATETIME NULL, caption TEXT NOT NULL, hashtags TEXT NOT NULL,
 status ENUM('idea','in_progress','awaiting_approval','approved','changes_requested','scheduled','published') NOT NULL DEFAULT 'idea',
 grid_file_id BIGINT UNSIGNED NULL, grid_position BIGINT NULL,
 version INT UNSIGNED NOT NULL DEFAULT 1,
 approved_by BIGINT UNSIGNED NULL, approved_at DATETIME NULL, auto_approved BOOLEAN NOT NULL DEFAULT 0,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY (company_id) REFERENCES companies(id),
 FOREIGN KEY (pillar_id, company_id) REFERENCES pillars(id, company_id),
 FOREIGN KEY (grid_file_id, company_id) REFERENCES files(id, company_id),
 FOREIGN KEY (approved_by) REFERENCES users(id), UNIQUE KEY uq_post_company (id, company_id),
 INDEX idx_post_calendar (company_id, publish_at), INDEX idx_post_status (company_id, status, publish_at),
 INDEX idx_auto_approve (status, publish_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE post_files (
 post_id BIGINT UNSIGNED NOT NULL, file_id BIGINT UNSIGNED NOT NULL,
 company_id BIGINT UNSIGNED NOT NULL, position SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 PRIMARY KEY (post_id, file_id), UNIQUE KEY uq_slide_position (post_id, position),
 FOREIGN KEY (post_id, company_id) REFERENCES posts(id, company_id) ON DELETE CASCADE,
 FOREIGN KEY (file_id, company_id) REFERENCES files(id, company_id), INDEX idx_post_file (file_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE comments (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL,
 subject_type ENUM('post','shoot_plan') NOT NULL, subject_id BIGINT UNSIGNED NOT NULL,
 user_id BIGINT UNSIGNED NOT NULL, body TEXT NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY (company_id) REFERENCES companies(id), FOREIGN KEY (user_id) REFERENCES users(id),
 INDEX idx_comment_thread (company_id, subject_type, subject_id, created_at)
 -- Polymorf reference: subject_id og forfatter kontrolleres i service før skrivning (fase 4/5).
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE messages (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL,
 user_id BIGINT UNSIGNED NOT NULL, request_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
 body TEXT NOT NULL, file_id BIGINT UNSIGNED NULL,
 read_by_admin_at DATETIME NULL, read_by_client_at DATETIME NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY (company_id) REFERENCES companies(id), FOREIGN KEY (user_id) REFERENCES users(id),
 FOREIGN KEY (file_id, company_id) REFERENCES files(id, company_id),
 UNIQUE KEY uq_message_request (user_id, request_key), UNIQUE KEY uq_message_company (id, company_id),
 INDEX idx_message_thread (company_id, created_at), INDEX idx_message_admin (read_by_admin_at, company_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS message_notifications (
 message_id BIGINT UNSIGNED PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL,
 recipient_role ENUM('admin','client') NOT NULL,
 last_attempt_at DATETIME NULL, sent_at DATETIME NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (message_id,company_id) REFERENCES messages(id,company_id) ON DELETE CASCADE,
 INDEX idx_message_mail_pending (sent_at,last_attempt_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE monthly_reports (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL,
 month DATE NOT NULL, followers INT UNSIGNED NOT NULL DEFAULT 0, reach INT UNSIGNED NOT NULL DEFAULT 0,
 impressions INT UNSIGNED NOT NULL DEFAULT 0, likes INT UNSIGNED NOT NULL DEFAULT 0,
 comments INT UNSIGNED NOT NULL DEFAULT 0, saves INT UNSIGNED NOT NULL DEFAULT 0,
 shares INT UNSIGNED NOT NULL DEFAULT 0, profile_visits INT UNSIGNED NOT NULL DEFAULT 0,
 link_clicks INT UNSIGNED NOT NULL DEFAULT 0,
 went_well TEXT NOT NULL, learned TEXT NOT NULL, next_month TEXT NOT NULL,
 version INT UNSIGNED NOT NULL DEFAULT 1,
 published BOOLEAN NOT NULL DEFAULT 0,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY (company_id) REFERENCES companies(id), UNIQUE KEY uq_report_month (company_id, month),
 UNIQUE KEY uq_report_company (id, company_id), CHECK (DAYOFMONTH(month) = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE report_top_posts (
 report_id BIGINT UNSIGNED NOT NULL, post_id BIGINT UNSIGNED NOT NULL,
 company_id BIGINT UNSIGNED NOT NULL, rank TINYINT UNSIGNED NOT NULL,
 PRIMARY KEY (report_id, post_id), UNIQUE KEY uq_report_rank (report_id, rank),
 FOREIGN KEY (report_id, company_id) REFERENCES monthly_reports(id, company_id) ON DELETE CASCADE,
 FOREIGN KEY (post_id, company_id) REFERENCES posts(id, company_id), CHECK (rank BETWEEN 1 AND 3)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Levering af forbrugsadvarsler, én pr. modtager og periode.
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

CREATE TABLE IF NOT EXISTS post_notifications (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 post_id BIGINT UNSIGNED NOT NULL, company_id BIGINT UNSIGNED NOT NULL,
 version INT UNSIGNED NOT NULL,
 event ENUM('awaiting_approval','approved','changes_requested','auto_approved') NOT NULL,
 post_title VARCHAR(180) NOT NULL, recipient_email VARCHAR(254) NOT NULL,
 sent_at DATETIME NULL, last_attempt_at DATETIME NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_post_notification (post_id, version, event),
 INDEX idx_post_notification_pending (sent_at, last_attempt_at),
 FOREIGN KEY (post_id, company_id) REFERENCES posts(id, company_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Forespørgsler fra alle tre services (migration 011 og 013).
CREATE TABLE leads (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 source VARCHAR(80) NOT NULL,
 service ENUM('social-media','content-creation','grafisk-design') NOT NULL DEFAULT 'social-media',
 source_request_id CHAR(64) NULL UNIQUE,
 company_name VARCHAR(180) NOT NULL,
 contact_name VARCHAR(180) NOT NULL,
 email VARCHAR(254) NOT NULL,
 phone VARCHAR(50) NOT NULL DEFAULT '',
 profile VARCHAR(500) NOT NULL DEFAULT '',
 message TEXT NOT NULL,
 details JSON NOT NULL,
 estimated_price DECIMAL(12,2) NOT NULL,
 transport_price DECIMAL(12,2) NULL, transport_km INT UNSIGNED NULL, postal_code CHAR(4) NULL,
 status ENUM('new','contacted','offer_sent','won','lost') NOT NULL DEFAULT 'new',
 internal_note TEXT NOT NULL,
 company_id BIGINT UNSIGNED NULL,
 consent_at DATETIME NOT NULL,
 status_changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 version INT UNSIGNED NOT NULL DEFAULT 1,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY (company_id) REFERENCES companies(id),
 INDEX idx_lead_service_date (service,created_at),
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

-- Registrér de ændringer, der allerede er indbygget i dette samlede schema.
-- Der findes ingen automatisk migrationskørsel i applikationen.
CREATE TABLE schema_migrations (
 migration VARCHAR(255) NOT NULL PRIMARY KEY,
 applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO schema_migrations (migration) VALUES
 ('003_meter_warnings.sql'),
 ('004_content_plan.sql'),
 ('005_content.sql'),
 ('006_analytics.sql'),
 ('007_brand.sql'),
 ('008_messages.sql'),
 ('009_portal_revisions.sql'),
 ('010_company_calendar_color.sql'),
 ('011_leads.sql'),
 ('012_brand_book.sql'),
 ('013_multi_service_inquiries.sql');
