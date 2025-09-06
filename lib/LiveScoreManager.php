<?php
require_once __DIR__ . '/Database.php';

class LiveScoreManager {
    private PDO $pdo;

    public function __construct() {
        $this->pdo = Database::getConnection();
    }

    public function startLiveGame(int $gameId): bool {
        $stmt = $this->pdo->prepare('
            INSERT INTO live_scores (game_id, is_live) 
            VALUES (?, TRUE)
            ON DUPLICATE KEY UPDATE is_live = TRUE, updated_at = NOW()
        ');
        return $stmt->execute([$gameId]);
    }

    public function updateScore(int $gameId, int $homeScore, int $awayScore, int $quarter = 1, ?string $timeRemaining = null): bool {
        $stmt = $this->pdo->prepare('
            UPDATE live_scores 
            SET home_score = ?, away_score = ?, quarter = ?, time_remaining = ?, updated_at = NOW()
            WHERE game_id = ?
        ');
        return $stmt->execute([$homeScore, $awayScore, $quarter, $timeRemaining, $gameId]);
    }

    public function endLiveGame(int $gameId): bool {
        $stmt = $this->pdo->prepare('
            UPDATE live_scores 
            SET is_live = FALSE, updated_at = NOW()
            WHERE game_id = ?
        ');
        return $stmt->execute([$gameId]);
    }

    public function getLiveScore(int $gameId): ?array {
        $stmt = $this->pdo->prepare('
            SELECT ls.*, g.game_datetime, ht.name as home_team_name, at.name as away_team_name
            FROM live_scores ls
            JOIN games g ON ls.game_id = g.id
            JOIN teams ht ON g.home_team_id = ht.id
            JOIN teams at ON g.away_team_id = at.id
            WHERE ls.game_id = ?
        ');
        $stmt->execute([$gameId]);
        return $stmt->fetch() ?: null;
    }

    public function getAllLiveGames(): array {
        $stmt = $this->pdo->query('
            SELECT ls.*, g.game_datetime, ht.name as home_team_name, at.name as away_team_name
            FROM live_scores ls
            JOIN games g ON ls.game_id = g.id
            JOIN teams ht ON g.home_team_id = ht.id
            JOIN teams at ON g.away_team_id = at.id
            WHERE ls.is_live = TRUE
            ORDER BY ls.updated_at DESC
        ');
        return $stmt->fetchAll();
    }

    public function getGameHistory(int $gameId): array {
        $stmt = $this->pdo->prepare('
            SELECT ls.*, g.game_datetime, ht.name as home_team_name, at.name as away_team_name
            FROM live_scores ls
            JOIN games g ON ls.game_id = g.id
            JOIN teams ht ON g.home_team_id = ht.id
            JOIN teams at ON g.away_team_id = at.id
            WHERE ls.game_id = ?
            ORDER BY ls.updated_at ASC
        ');
        $stmt->execute([$gameId]);
        return $stmt->fetchAll();
    }
}
