-- Fase 6: versionskontrol på månedsanalyser. Kan køres igen.
ALTER TABLE monthly_reports ADD COLUMN IF NOT EXISTS version INT UNSIGNED NOT NULL DEFAULT 1;
