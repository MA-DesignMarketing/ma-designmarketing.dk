-- Kun de aftalte rettelser. Bevarer eksisterende opslag, filer og kundedata.
ALTER TABLE companies ADD COLUMN IF NOT EXISTS contact_name VARCHAR(180) NOT NULL DEFAULT '';
ALTER TABLE companies ADD COLUMN IF NOT EXISTS contact_phone VARCHAR(50) NOT NULL DEFAULT '';
ALTER TABLE companies ADD COLUMN IF NOT EXISTS internal_note TEXT NULL;
ALTER TABLE companies ADD COLUMN IF NOT EXISTS contract_stored_name VARCHAR(80) NULL;
ALTER TABLE companies ADD COLUMN IF NOT EXISTS contract_original_name VARCHAR(255) NULL;
ALTER TABLE companies ADD COLUMN IF NOT EXISTS contract_size BIGINT UNSIGNED NULL;
ALTER TABLE folders ADD COLUMN IF NOT EXISTS drive_url VARCHAR(2048) NULL;
ALTER TABLE folders ADD COLUMN IF NOT EXISTS image_stored_name VARCHAR(80) NULL;
ALTER TABLE folders ADD COLUMN IF NOT EXISTS image_mime VARCHAR(100) NULL;
ALTER TABLE folders ADD COLUMN IF NOT EXISTS image_size BIGINT UNSIGNED NULL;
-- Fastfrys gamle filers deling, før Drive-mapper og shootplaner adskilles.
ALTER TABLE files ADD COLUMN IF NOT EXISTS client_visible BOOLEAN NOT NULL DEFAULT 0;
SET @file_visibility_ddl = IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='folders' AND COLUMN_NAME='shoot_plan_id'), 'UPDATE files fi LEFT JOIN folders f ON f.id=fi.folder_id AND f.company_id=fi.company_id LEFT JOIN shoot_plans sp ON sp.id=f.shoot_plan_id AND sp.company_id=f.company_id SET fi.client_visible=IF(f.shared=1 AND (f.shoot_plan_id IS NULL OR sp.status IN (''shared'',''done'')),1,0)', 'SELECT 1');
PREPARE file_visibility_change FROM @file_visibility_ddl;
EXECUTE file_visibility_change;
DEALLOCATE PREPARE file_visibility_change;
-- Bevar gamle mapper private, hvis de var skjult af en kladdeshootplan.
SET @visibility_ddl = IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='folders' AND COLUMN_NAME='shoot_plan_id'), 'UPDATE folders f LEFT JOIN shoot_plans sp ON sp.id=f.shoot_plan_id AND sp.company_id=f.company_id SET f.shared=0 WHERE f.shoot_plan_id IS NOT NULL AND (sp.status IS NULL OR sp.status NOT IN (''shared'',''done''))', 'SELECT 1');
PREPARE visibility_change FROM @visibility_ddl;
EXECUTE visibility_change;
DEALLOCATE PREPARE visibility_change;
SET @folder_fk = (SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='folders' AND COLUMN_NAME='shoot_plan_id' AND REFERENCED_TABLE_NAME IS NOT NULL LIMIT 1);
SET @folder_ddl = IF(@folder_fk IS NULL, 'SELECT 1', CONCAT('ALTER TABLE folders DROP FOREIGN KEY `', REPLACE(@folder_fk,'`','``'), '`'));
PREPARE folder_change FROM @folder_ddl;
EXECUTE folder_change;
DEALLOCATE PREPARE folder_change;
ALTER TABLE folders ADD INDEX IF NOT EXISTS idx_folder_name (company_id,name);
ALTER TABLE folders DROP INDEX IF EXISTS idx_folder_order;
ALTER TABLE folders DROP COLUMN IF EXISTS shoot_plan_id;
ALTER TABLE folders DROP COLUMN IF EXISTS sort_order;
ALTER TABLE files ADD COLUMN IF NOT EXISTS purpose ENUM('content','post','message') NOT NULL DEFAULT 'content';
UPDATE files f JOIN messages m ON m.file_id=f.id AND m.company_id=f.company_id SET f.purpose='message' WHERE f.folder_id IS NULL;
