SET NAMES utf8mb4;
ALTER TABLE posts ADD COLUMN IF NOT EXISTS version INT UNSIGNED NOT NULL DEFAULT 1;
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
