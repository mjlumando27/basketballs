-- Add role to users and seed default admin

ALTER TABLE users
	ADD COLUMN role ENUM('player','admin') NOT NULL DEFAULT 'player' AFTER password_hash;

-- Seed a default admin if none exists (email: admin@example.com, password: admin123)
INSERT INTO users (full_name, email, password_hash, role)
SELECT 'Administrator', 'admin@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'
WHERE NOT EXISTS (SELECT 1 FROM users WHERE role = 'admin');


