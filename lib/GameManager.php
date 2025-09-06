<?php
require_once __DIR__ . '/Database.php';

class GameManager {
    private PDO $pdo;

    public function __construct() {
        $this->pdo = Database::getConnection();
    }

    public function createGame(array $gameData): int {
        $stmt = $this->pdo->prepare(
            'INSERT INTO games (home_team_id, away_team_id, game_datetime, location) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([
            $gameData['home_team_id'],
            $gameData['away_team_id'],
            $gameData['game_datetime'],
            $gameData['location'] ?? null
        ]);
        return Database::lastInsertId();
    }

    public function getAllGames(): array {
        $stmt = $this->pdo->query("
            SELECT g.*, 
                   ht.name AS home_name, 
                   at.name AS away_name 
            FROM games g 
            JOIN teams ht ON g.home_team_id = ht.id 
            JOIN teams at ON g.away_team_id = at.id 
            ORDER BY g.game_datetime ASC
        ");
        return $stmt->fetchAll();
    }

    public function getUpcomingGames(): array {
        $stmt = $this->pdo->prepare("
            SELECT g.*, 
                   ht.name AS home_name, 
                   at.name AS away_name 
            FROM games g 
            JOIN teams ht ON g.home_team_id = ht.id 
            JOIN teams at ON g.away_team_id = at.id 
            WHERE g.game_datetime > NOW()
            ORDER BY g.game_datetime ASC
        ");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getRecentGames(int $limit = 10): array {
        $stmt = $this->pdo->prepare("
            SELECT g.*, 
                   ht.name AS home_name, 
                   at.name AS away_name 
            FROM games g 
            JOIN teams ht ON g.home_team_id = ht.id 
            JOIN teams at ON g.away_team_id = at.id 
            WHERE g.game_datetime <= NOW()
            ORDER BY g.game_datetime DESC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }

    public function getTeamGames(int $teamId): array {
        $stmt = $this->pdo->prepare("
            SELECT g.*, 
                   ht.name AS home_name, 
                   at.name AS away_name 
            FROM games g 
            JOIN teams ht ON g.home_team_id = ht.id 
            JOIN teams at ON g.away_team_id = at.id 
            WHERE g.home_team_id = ? OR g.away_team_id = ?
            ORDER BY g.game_datetime ASC
        ");
        $stmt->execute([$teamId, $teamId]);
        return $stmt->fetchAll();
    }

    public function validateGameData(array $data): array {
        $errors = [];

        if (empty($data['home_team_id']) || empty($data['away_team_id'])) {
            $errors[] = 'Both home and away teams are required.';
        } elseif ($data['home_team_id'] == $data['away_team_id']) {
            $errors[] = 'Home and away teams must be different.';
        }

        if (empty($data['game_datetime'])) {
            $errors[] = 'Game date and time are required.';
        } elseif (strtotime($data['game_datetime']) <= time()) {
            $errors[] = 'Game must be scheduled for a future date and time.';
        }

        return $errors;
    }
}
