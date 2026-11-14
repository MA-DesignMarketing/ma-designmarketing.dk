-- Tre services i prisberegneren. Kør én gang efter migration 012, efter backup.
ALTER TABLE leads
 ADD COLUMN service ENUM('social-media','content-creation','grafisk-design') NOT NULL DEFAULT 'social-media' AFTER source,
 ADD COLUMN details JSON NULL AFTER message,
 ADD COLUMN transport_price DECIMAL(12,2) NULL AFTER estimated_price,
 ADD COLUMN transport_km INT UNSIGNED NULL AFTER transport_price,
 ADD COLUMN postal_code CHAR(4) NULL AFTER transport_km,
 ADD INDEX idx_lead_service_date (service,created_at);

-- Kopiér samtlige oprindelige valg, før de gamle kolonner fjernes.
UPDATE leads SET details=JSON_OBJECT('posts_per_month',posts_per_month,'stories_per_month',stories_per_month,'content_option',content_option),updated_at=updated_at;
ALTER TABLE leads
 MODIFY COLUMN details JSON NOT NULL,
 DROP COLUMN posts_per_month,
 DROP COLUMN stories_per_month,
 DROP COLUMN content_option;
