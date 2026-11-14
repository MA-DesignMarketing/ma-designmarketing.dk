-- Brandbog: kør én gang efter migration 011. Tag backup først. Ingen eksisterende tekst slettes.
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

ALTER TABLE brand_profiles
 ADD COLUMN visual_intro TEXT NOT NULL DEFAULT '',
 ADD COLUMN audience_details TEXT NOT NULL DEFAULT '';
ALTER TABLE personas
 ADD COLUMN details TEXT NOT NULL DEFAULT '',
 ADD COLUMN file_id BIGINT UNSIGNED NULL,
 ADD CONSTRAINT fk_persona_brand_file FOREIGN KEY (file_id,company_id) REFERENCES brand_files(id,company_id);
ALTER TABLE pillars ADD COLUMN examples TEXT NOT NULL DEFAULT '';
ALTER TABLE hashtag_sets
 ADD COLUMN description TEXT NOT NULL DEFAULT '',
 ADD COLUMN sort_order INT NOT NULL DEFAULT 0;

-- Eksisterende tekster bliver i deres oprindelige felter og vises i den nye brandbog.
-- Eksisterende delte brandmaterialer genbruges uden at flytte eller slette fysiske filer.
INSERT INTO brand_files (company_id,original_name,stored_name,mime,size,source_file_id)
 SELECT company_id,original_name,stored_name,mime,size,id FROM files
 WHERE is_brand_asset=1 AND client_visible=1;
INSERT INTO brand_materials (company_id,name,description,url,file_id,sort_order)
 SELECT company_id,original_name,'','',id,id FROM brand_files WHERE source_file_id IS NOT NULL;
