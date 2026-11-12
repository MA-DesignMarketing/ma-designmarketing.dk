-- Fase 8: vedhæftninger uden contentmappe, formularnøgle og mailkø.
ALTER TABLE files MODIFY COLUMN folder_id BIGINT UNSIGNED NULL;
ALTER TABLE messages ADD COLUMN IF NOT EXISTS request_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL;
ALTER TABLE messages ADD UNIQUE INDEX IF NOT EXISTS uq_message_request (user_id,request_key);
ALTER TABLE messages ADD UNIQUE INDEX IF NOT EXISTS uq_message_company (id,company_id);
CREATE TABLE IF NOT EXISTS message_notifications (
 message_id BIGINT UNSIGNED PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL,
 recipient_role ENUM('admin','client') NOT NULL,
 last_attempt_at DATETIME NULL, sent_at DATETIME NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (message_id,company_id) REFERENCES messages(id,company_id) ON DELETE CASCADE,
 INDEX idx_message_mail_pending (sent_at,last_attempt_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
