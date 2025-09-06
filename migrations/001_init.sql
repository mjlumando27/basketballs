-- Initial schema for Basketball League Management

CREATE TABLE IF NOT EXISTS teams (
	id INT AUTO_INCREMENT PRIMARY KEY,
	name VARCHAR(150) NOT NULL,
	coach_name VARCHAR(150) NOT NULL,
	logo_path VARCHAR(255) NULL,
	status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
	created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS players (
	id INT AUTO_INCREMENT PRIMARY KEY,
	team_id INT NOT NULL,
	full_name VARCHAR(150) NOT NULL,
	jersey_number INT NULL,
	photo_path VARCHAR(255) NULL,
	created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
	CONSTRAINT fk_players_team FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS settings (
	key_name VARCHAR(100) PRIMARY KEY,
	value_text VARCHAR(255) NOT NULL
);

INSERT INTO settings (key_name, value_text)
    VALUES ('max_team_slots', '8')
ON DUPLICATE KEY UPDATE value_text = VALUES(value_text);

CREATE TABLE IF NOT EXISTS games (
	id INT AUTO_INCREMENT PRIMARY KEY,
	home_team_id INT NOT NULL,
	away_team_id INT NOT NULL,
	game_datetime DATETIME NOT NULL,
	location VARCHAR(150) NULL,
	created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
	CONSTRAINT fk_games_home_team FOREIGN KEY (home_team_id) REFERENCES teams(id) ON DELETE CASCADE,
	CONSTRAINT fk_games_away_team FOREIGN KEY (away_team_id) REFERENCES teams(id) ON DELETE CASCADE
);


