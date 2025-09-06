-- Add access_code and remarks to teams; add league branding settings

ALTER TABLE teams
	ADD COLUMN access_code VARCHAR(64) NULL UNIQUE AFTER status,
	ADD COLUMN remarks TEXT NULL AFTER access_code;

-- Backfill access_code for existing rows
UPDATE teams SET access_code = CONCAT('T', LPAD(id, 6, '0')) WHERE access_code IS NULL;

-- Branding settings
INSERT INTO settings (key_name, value_text) VALUES
    ('league_title', 'City Basketball League'),
    ('league_logo', '')
ON DUPLICATE KEY UPDATE value_text = VALUES(value_text);


