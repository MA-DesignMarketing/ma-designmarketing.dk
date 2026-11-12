-- Kør én gang efter 009. Eksisterende kunder får en synlig standardfarve.
ALTER TABLE companies ADD COLUMN color CHAR(7) NOT NULL DEFAULT '#A65D3B' AFTER name;
