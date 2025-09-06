<?php
require_once __DIR__ . '/Database.php';

class TournamentManager {
    private PDO $pdo;

    public function __construct() {
        $this->pdo = Database::getConnection();
    }

    public function createTournament(array $data): int {
        $stmt = $this->pdo->prepare(
            'INSERT INTO tournaments (name, type, start_date, end_date, max_teams) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['name'],
            $data['type'],
            $data['start_date'],
            $data['end_date'] ?? null,
            $data['max_teams'] ?? 16
        ]);
        return Database::lastInsertId();
    }

    public function addTeamToTournament(int $tournamentId, int $teamId, ?int $seed = null): bool {
        $stmt = $this->pdo->prepare(
            'INSERT INTO tournament_teams (tournament_id, team_id, seed) VALUES (?, ?, ?)'
        );
        return $stmt->execute([$tournamentId, $teamId, $seed]);
    }

    public function generateBracket(int $tournamentId): array {
        $tournament = $this->getTournament($tournamentId);
        if (!$tournament) {
            throw new Exception('Tournament not found');
        }

        $teams = $this->getTournamentTeams($tournamentId);
        if (count($teams) < 2) {
            throw new Exception('At least 2 teams required for tournament');
        }

        // Clear existing matches
        $this->pdo->prepare('DELETE FROM tournament_matches WHERE tournament_id = ?')
            ->execute([$tournamentId]);

        $bracket = [];
        $teamCount = count($teams);
        $rounds = ceil(log($teamCount, 2));
        
        // Generate bracket structure
        for ($round = 1; $round <= $rounds; $round++) {
            $matchesInRound = pow(2, $rounds - $round);
            $bracket[$round] = [];
            
            for ($match = 1; $match <= $matchesInRound; $match++) {
                $matchId = $this->createTournamentMatch($tournamentId, $round, $match);
                $bracket[$round][] = [
                    'match_id' => $matchId,
                    'round' => $round,
                    'match_number' => $match,
                    'home_team' => null,
                    'away_team' => null,
                    'home_score' => null,
                    'away_score' => null,
                    'winner' => null
                ];
            }
        }

        // Assign teams to first round
        $this->assignTeamsToFirstRound($tournamentId, $teams, $bracket[1]);

        return $bracket;
    }

    private function createTournamentMatch(int $tournamentId, int $round, int $matchNumber): int {
        $stmt = $this->pdo->prepare(
            'INSERT INTO tournament_matches (tournament_id, round_number, match_number) VALUES (?, ?, ?)'
        );
        $stmt->execute([$tournamentId, $round, $matchNumber]);
        return Database::lastInsertId();
    }

    private function assignTeamsToFirstRound(int $tournamentId, array $teams, array $firstRoundMatches): void {
        $teamCount = count($teams);
        $matchesCount = count($firstRoundMatches);
        
        // Shuffle teams for random seeding
        shuffle($teams);
        
        $teamIndex = 0;
        foreach ($firstRoundMatches as $match) {
            if ($teamIndex < $teamCount) {
                $this->pdo->prepare(
                    'UPDATE tournament_matches SET home_team_id = ? WHERE id = ?'
                )->execute([$teams[$teamIndex]['team_id'], $match['match_id']]);
                $teamIndex++;
            }
            
            if ($teamIndex < $teamCount) {
                $this->pdo->prepare(
                    'UPDATE tournament_matches SET away_team_id = ? WHERE id = ?'
                )->execute([$teams[$teamIndex]['team_id'], $match['match_id']]);
                $teamIndex++;
            }
        }
    }

    public function updateMatchResult(int $matchId, int $homeScore, int $awayScore): bool {
        $winnerId = $homeScore > $awayScore ? 
            $this->getMatchHomeTeam($matchId) : 
            $this->getMatchAwayTeam($matchId);

        $stmt = $this->pdo->prepare(
            'UPDATE tournament_matches SET home_score = ?, away_score = ?, winner_team_id = ?, status = ? WHERE id = ?'
        );
        return $stmt->execute([$homeScore, $awayScore, $winnerId, 'completed', $matchId]);
    }

    public function getTournament(int $tournamentId): ?array {
        $stmt = $this->pdo->prepare('SELECT * FROM tournaments WHERE id = ?');
        $stmt->execute([$tournamentId]);
        return $stmt->fetch() ?: null;
    }

    public function getTournamentTeams(int $tournamentId): array {
        $stmt = $this->pdo->prepare('
            SELECT tt.*, t.name as team_name, t.coach_name 
            FROM tournament_teams tt 
            JOIN teams t ON tt.team_id = t.id 
            WHERE tt.tournament_id = ? 
            ORDER BY tt.seed ASC, t.name ASC
        ');
        $stmt->execute([$tournamentId]);
        return $stmt->fetchAll();
    }

    public function getTournamentBracket(int $tournamentId): array {
        $stmt = $this->pdo->prepare('
            SELECT tm.*, 
                   ht.name as home_team_name, 
                   at.name as away_team_name,
                   wt.name as winner_team_name
            FROM tournament_matches tm
            LEFT JOIN teams ht ON tm.home_team_id = ht.id
            LEFT JOIN teams at ON tm.away_team_id = at.id
            LEFT JOIN teams wt ON tm.winner_team_id = wt.id
            WHERE tm.tournament_id = ?
            ORDER BY tm.round_number ASC, tm.match_number ASC
        ');
        $stmt->execute([$tournamentId]);
        return $stmt->fetchAll();
    }

    public function getAllTournaments(): array {
        $stmt = $this->pdo->query('SELECT * FROM tournaments ORDER BY created_at DESC');
        return $stmt->fetchAll();
    }

    private function getMatchHomeTeam(int $matchId): ?int {
        $stmt = $this->pdo->prepare('SELECT home_team_id FROM tournament_matches WHERE id = ?');
        $stmt->execute([$matchId]);
        $result = $stmt->fetch();
        return $result ? $result['home_team_id'] : null;
    }

    private function getMatchAwayTeam(int $matchId): ?int {
        $stmt = $this->pdo->prepare('SELECT away_team_id FROM tournament_matches WHERE id = ?');
        $stmt->execute([$matchId]);
        $result = $stmt->fetch();
        return $result ? $result['away_team_id'] : null;
    }
}
