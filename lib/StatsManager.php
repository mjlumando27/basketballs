<?php
require_once __DIR__ . '/Database.php';

class StatsManager {
    private PDO $pdo;

    public function __construct() {
        $this->pdo = Database::getConnection();
    }

    public function recordGameResult(int $gameId, int $homeScore, int $awayScore, ?string $notes = null): int {
        // Update or create game result
        $stmt = $this->pdo->prepare('
            INSERT INTO game_results (game_id, home_score, away_score, notes, status, completed_at) 
            VALUES (?, ?, ?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE 
            home_score = VALUES(home_score), 
            away_score = VALUES(away_score), 
            notes = VALUES(notes), 
            status = VALUES(status),
            completed_at = VALUES(completed_at)
        ');
        $stmt->execute([$gameId, $homeScore, $awayScore, $notes, 'completed']);
        
        $resultId = Database::lastInsertId();
        
        // Update team standings
        $this->updateTeamStandings($gameId, $homeScore, $awayScore);
        
        return $resultId;
    }

    public function recordPlayerStats(int $gameId, int $playerId, array $stats): bool {
        $stmt = $this->pdo->prepare('
            INSERT INTO player_stats (
                game_id, player_id, points, rebounds, assists, steals, blocks, 
                turnovers, fouls, minutes_played, field_goals_made, field_goals_attempted,
                three_pointers_made, three_pointers_attempted, free_throws_made, free_throws_attempted
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
            points = VALUES(points), rebounds = VALUES(rebounds), assists = VALUES(assists),
            steals = VALUES(steals), blocks = VALUES(blocks), turnovers = VALUES(turnovers),
            fouls = VALUES(fouls), minutes_played = VALUES(minutes_played),
            field_goals_made = VALUES(field_goals_made), field_goals_attempted = VALUES(field_goals_attempted),
            three_pointers_made = VALUES(three_pointers_made), three_pointers_attempted = VALUES(three_pointers_attempted),
            free_throws_made = VALUES(free_throws_made), free_throws_attempted = VALUES(free_throws_attempted)
        ');
        
        return $stmt->execute([
            $gameId, $playerId,
            $stats['points'] ?? 0,
            $stats['rebounds'] ?? 0,
            $stats['assists'] ?? 0,
            $stats['steals'] ?? 0,
            $stats['blocks'] ?? 0,
            $stats['turnovers'] ?? 0,
            $stats['fouls'] ?? 0,
            $stats['minutes_played'] ?? 0,
            $stats['field_goals_made'] ?? 0,
            $stats['field_goals_attempted'] ?? 0,
            $stats['three_pointers_made'] ?? 0,
            $stats['three_pointers_attempted'] ?? 0,
            $stats['free_throws_made'] ?? 0,
            $stats['free_throws_attempted'] ?? 0
        ]);
    }

    public function getPlayerStats(int $playerId, ?int $gameId = null): array {
        $sql = '
            SELECT ps.*, p.full_name, p.jersey_number, g.game_datetime, 
                   ht.name as home_team, at.name as away_team
            FROM player_stats ps
            JOIN players p ON ps.player_id = p.id
            JOIN games g ON ps.game_id = g.id
            JOIN teams ht ON g.home_team_id = ht.id
            JOIN teams at ON g.away_team_id = at.id
            WHERE ps.player_id = ?
        ';
        
        $params = [$playerId];
        
        if ($gameId) {
            $sql .= ' AND ps.game_id = ?';
            $params[] = $gameId;
        }
        
        $sql .= ' ORDER BY g.game_datetime DESC';
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getPlayerSeasonStats(int $playerId): array {
        $stmt = $this->pdo->prepare('
            SELECT 
                COUNT(*) as games_played,
                SUM(ps.points) as total_points,
                AVG(ps.points) as avg_points,
                SUM(ps.rebounds) as total_rebounds,
                AVG(ps.rebounds) as avg_rebounds,
                SUM(ps.assists) as total_assists,
                AVG(ps.assists) as avg_assists,
                SUM(ps.steals) as total_steals,
                AVG(ps.steals) as avg_steals,
                SUM(ps.blocks) as total_blocks,
                AVG(ps.blocks) as avg_blocks,
                SUM(ps.turnovers) as total_turnovers,
                AVG(ps.turnovers) as avg_turnovers,
                SUM(ps.field_goals_made) as total_fg_made,
                SUM(ps.field_goals_attempted) as total_fg_attempted,
                CASE 
                    WHEN SUM(ps.field_goals_attempted) > 0 
                    THEN (SUM(ps.field_goals_made) / SUM(ps.field_goals_attempted)) * 100 
                    ELSE 0 
                END as fg_percentage,
                SUM(ps.three_pointers_made) as total_3pt_made,
                SUM(ps.three_pointers_attempted) as total_3pt_attempted,
                CASE 
                    WHEN SUM(ps.three_pointers_attempted) > 0 
                    THEN (SUM(ps.three_pointers_made) / SUM(ps.three_pointers_attempted)) * 100 
                    ELSE 0 
                END as three_point_percentage,
                SUM(ps.free_throws_made) as total_ft_made,
                SUM(ps.free_throws_attempted) as total_ft_attempted,
                CASE 
                    WHEN SUM(ps.free_throws_attempted) > 0 
                    THEN (SUM(ps.free_throws_made) / SUM(ps.free_throws_attempted)) * 100 
                    ELSE 0 
                END as free_throw_percentage
            FROM player_stats ps
            WHERE ps.player_id = ?
        ');
        $stmt->execute([$playerId]);
        return $stmt->fetch() ?: [];
    }

    public function getTeamStandings(): array {
        $stmt = $this->pdo->query('
            SELECT ts.*, t.name as team_name, t.coach_name
            FROM team_standings ts
            JOIN teams t ON ts.team_id = t.id
            WHERE t.status = "approved"
            ORDER BY ts.win_percentage DESC, ts.point_differential DESC, ts.games_played ASC
        ');
        return $stmt->fetchAll();
    }

    public function updateTeamStandings(int $gameId, int $homeScore, int $awayScore): void {
        // Get game teams
        $stmt = $this->pdo->prepare('SELECT home_team_id, away_team_id FROM games WHERE id = ?');
        $stmt->execute([$gameId]);
        $game = $stmt->fetch();
        
        if (!$game) return;
        
        $homeTeamId = $game['home_team_id'];
        $awayTeamId = $game['away_team_id'];
        
        // Determine winner
        $homeWon = $homeScore > $awayScore;
        
        // Update home team standings
        $this->updateTeamStanding($homeTeamId, $homeWon, $homeScore, $awayScore);
        
        // Update away team standings
        $this->updateTeamStanding($awayTeamId, !$homeWon, $awayScore, $homeScore);
    }

    private function updateTeamStanding(int $teamId, bool $won, int $pointsFor, int $pointsAgainst): void {
        // Get current standings
        $stmt = $this->pdo->prepare('SELECT * FROM team_standings WHERE team_id = ?');
        $stmt->execute([$teamId]);
        $standing = $stmt->fetch();
        
        if ($standing) {
            // Update existing
            $newWins = $standing['wins'] + ($won ? 1 : 0);
            $newLosses = $standing['losses'] + ($won ? 0 : 1);
            $newGamesPlayed = $standing['games_played'] + 1;
            $newPointsFor = $standing['points_for'] + $pointsFor;
            $newPointsAgainst = $standing['points_against'] + $pointsAgainst;
            $newPointDifferential = $newPointsFor - $newPointsAgainst;
            $newWinPercentage = $newGamesPlayed > 0 ? $newWins / $newGamesPlayed : 0;
            
            $stmt = $this->pdo->prepare('
                UPDATE team_standings SET 
                games_played = ?, wins = ?, losses = ?, points_for = ?, 
                points_against = ?, point_differential = ?, win_percentage = ?
                WHERE team_id = ?
            ');
            $stmt->execute([
                $newGamesPlayed, $newWins, $newLosses, $newPointsFor,
                $newPointsAgainst, $newPointDifferential, $newWinPercentage, $teamId
            ]);
        } else {
            // Create new standing
            $stmt = $this->pdo->prepare('
                INSERT INTO team_standings 
                (team_id, games_played, wins, losses, points_for, points_against, point_differential, win_percentage)
                VALUES (?, 1, ?, ?, ?, ?, ?, ?)
            ');
            $stmt->execute([
                $teamId,
                $won ? 1 : 0,
                $won ? 0 : 1,
                $pointsFor,
                $pointsAgainst,
                $pointsFor - $pointsAgainst,
                $won ? 1.0 : 0.0
            ]);
        }
    }

    public function getGameResults(int $gameId): ?array {
        $stmt = $this->pdo->prepare('SELECT * FROM game_results WHERE game_id = ?');
        $stmt->execute([$gameId]);
        return $stmt->fetch() ?: null;
    }

    public function getTopPerformers(string $stat, int $limit = 10): array {
        $validStats = ['points', 'rebounds', 'assists', 'steals', 'blocks'];
        if (!in_array($stat, $validStats)) {
            throw new Exception('Invalid stat: ' . $stat);
        }
        
        $stmt = $this->pdo->prepare("
            SELECT p.full_name, p.jersey_number, t.name as team_name, 
                   SUM(ps.$stat) as total_$stat, AVG(ps.$stat) as avg_$stat
            FROM player_stats ps
            JOIN players p ON ps.player_id = p.id
            JOIN teams t ON p.team_id = t.id
            GROUP BY p.id, p.full_name, p.jersey_number, t.name
            ORDER BY total_$stat DESC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }
}
