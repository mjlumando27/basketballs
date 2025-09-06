<?php
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Auth.php';

class TeamManager {
    private PDO $pdo;

    public function __construct() {
        $this->pdo = Database::getConnection();
    }

    public function createTeam(array $teamData, int $userId): int {
        Database::beginTransaction();
        try {
            // Insert team
            $stmt = $this->pdo->prepare(
                'INSERT INTO teams (name, coach_name, logo_path, user_id) VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([
                $teamData['name'],
                $teamData['coach_name'],
                $teamData['logo_path'] ?? null,
                $userId
            ]);
            
            $teamId = Database::lastInsertId();
            
            // Generate access code
            $accessCode = Auth::generateAccessCode($teamId);
            $this->pdo->prepare('UPDATE teams SET access_code = ? WHERE id = ?')
                ->execute([$accessCode, $teamId]);
            
            // Insert players
            if (!empty($teamData['players'])) {
                $playerStmt = $this->pdo->prepare(
                    'INSERT INTO players (team_id, full_name, jersey_number) VALUES (?, ?, ?)'
                );
                
                foreach ($teamData['players'] as $player) {
                    if (!empty($player['name'])) {
                        $playerStmt->execute([
                            $teamId,
                            $player['name'],
                            $player['jersey'] ?? null
                        ]);
                    }
                }
            }
            
            Database::commit();
            return $teamId;
        } catch (Exception $e) {
            Database::rollback();
            throw $e;
        }
    }

    public function updateTeam(int $teamId, array $teamData, int $userId): bool {
        // Verify ownership
        $stmt = $this->pdo->prepare('SELECT user_id FROM teams WHERE id = ?');
        $stmt->execute([$teamId]);
        $team = $stmt->fetch();
        
        if (!$team || $team['user_id'] != $userId) {
            return false;
        }

        Database::beginTransaction();
        try {
            // Update team info
            $stmt = $this->pdo->prepare(
                'UPDATE teams SET name = ?, coach_name = ?, logo_path = ? WHERE id = ?'
            );
            $stmt->execute([
                $teamData['name'],
                $teamData['coach_name'],
                $teamData['logo_path'] ?? null,
                $teamId
            ]);

            // Update players
            if (isset($teamData['players'])) {
                // Delete existing players
                $this->pdo->prepare('DELETE FROM players WHERE team_id = ?')
                    ->execute([$teamId]);

                // Insert new players
                if (!empty($teamData['players'])) {
                    $playerStmt = $this->pdo->prepare(
                        'INSERT INTO players (team_id, full_name, jersey_number) VALUES (?, ?, ?)'
                    );
                    
                    foreach ($teamData['players'] as $player) {
                        if (!empty($player['name'])) {
                            $playerStmt->execute([
                                $teamId,
                                $player['name'],
                                $player['jersey'] ?? null
                            ]);
                        }
                    }
                }
            }

            Database::commit();
            return true;
        } catch (Exception $e) {
            Database::rollback();
            throw $e;
        }
    }

    public function getTeamByUserId(int $userId): ?array {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM teams WHERE user_id = ? ORDER BY created_at DESC LIMIT 1'
        );
        $stmt->execute([$userId]);
        return $stmt->fetch() ?: null;
    }

    public function getTeamByAccessCode(string $accessCode): ?array {
        $stmt = $this->pdo->prepare('SELECT * FROM teams WHERE access_code = ?');
        $stmt->execute([$accessCode]);
        return $stmt->fetch() ?: null;
    }

    public function getTeamPlayers(int $teamId): array {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM players WHERE team_id = ? ORDER BY id ASC'
        );
        $stmt->execute([$teamId]);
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

    public function getAllTeams(): array {
        $stmt = $this->pdo->query('SELECT * FROM teams ORDER BY created_at DESC');
        return $stmt->fetchAll();
    }

    public function getApprovedTeams(): array {
        $stmt = $this->pdo->query(
            "SELECT * FROM teams WHERE status = 'approved' ORDER BY name ASC"
        );
        return $stmt->fetchAll();
    }

    public function updateTeamStatus(int $teamId, string $status, string $remarks = ''): bool {
        $stmt = $this->pdo->prepare(
            'UPDATE teams SET status = ?, remarks = ? WHERE id = ?'
        );
        return $stmt->execute([$status, $remarks, $teamId]);
    }
}
