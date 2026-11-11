-- Fase 7: fælles versionskontrol for brandprofil og brandredigering.
ALTER TABLE brand_profiles ADD COLUMN IF NOT EXISTS version INT UNSIGNED NOT NULL DEFAULT 1;
