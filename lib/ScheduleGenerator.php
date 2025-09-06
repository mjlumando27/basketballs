<?php
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/TeamManager.php';
require_once __DIR__ . '/GameManager.php';

class ScheduleGenerator {
    private PDO $pdo;
    private TeamManager $teamManager;
    private GameManager $gameManager;
    
    // Schedule constraints
    private int $maxGamesPerDay;
    private int $gamesPerWeek;
    private array $availableDays;
    private string $startTime;
    private string $endTime;
    private int $gameDurationMinutes;
    
    public function __construct() {
        $this->pdo = Database::getConnection();
        $this->teamManager = new TeamManager();
        $this->gameManager = new GameManager();
        
        // Default schedule constraints
        $this->maxGamesPerDay = 4;
        $this->gamesPerWeek = 3;
        $this->availableDays = [1, 2, 3, 4, 5, 6, 0]; // Monday to Sunday
        $this->startTime = '18:00';
        $this->endTime = '22:00';
        $this->gameDurationMinutes = 90; // 1.5 hours including warmup
    }
    
    public function setConstraints(array $constraints): void {
        $this->maxGamesPerDay = $constraints['max_games_per_day'] ?? $this->maxGamesPerDay;
        $this->gamesPerWeek = $constraints['games_per_week'] ?? $this->gamesPerWeek;
        $this->availableDays = $constraints['available_days'] ?? $this->availableDays;
        $this->startTime = $constraints['start_time'] ?? $this->startTime;
        $this->endTime = $constraints['end_time'] ?? $this->endTime;
        $this->gameDurationMinutes = $constraints['game_duration'] ?? $this->gameDurationMinutes;
    }
    
    public function generateSchedule(string $startDate, string $endDate, ?string $location = null): array {
        $teams = $this->teamManager->getApprovedTeams();
        
        if (count($teams) < 2) {
            throw new Exception('At least 2 teams required to generate schedule');
        }
        
        // Generate all possible matchups
        $matchups = $this->generateMatchups($teams);
        
        // Create game slots
        $gameSlots = $this->createGameSlots($startDate, $endDate);
        
        // Assign games to slots
        $scheduledGames = $this->assignGamesToSlots($matchups, $gameSlots);
        
        // Save games to database
        $savedGames = [];
        foreach ($scheduledGames as $game) {
            try {
                $gameId = $this->gameManager->createGame([
                    'home_team_id' => $game['home_team_id'],
                    'away_team_id' => $game['away_team_id'],
                    'game_datetime' => $game['game_datetime'],
                    'location' => $location
                ]);
                $savedGames[] = $gameId;
            } catch (Exception $e) {
                // Log error but continue
                error_log("Failed to save game: " . $e->getMessage());
            }
        }
        
        return [
            'total_games' => count($scheduledGames),
            'saved_games' => count($savedGames),
            'schedule' => $scheduledGames,
            'teams' => $teams
        ];
    }
    
    private function generateMatchups(array $teams): array {
        $matchups = [];
        $teamCount = count($teams);
        
        // Round-robin tournament: each team plays every other team
        for ($i = 0; $i < $teamCount; $i++) {
            for ($j = $i + 1; $j < $teamCount; $j++) {
                $matchups[] = [
                    'home_team_id' => $teams[$i]['id'],
                    'away_team_id' => $teams[$j]['id'],
                    'home_team_name' => $teams[$i]['name'],
                    'away_team_name' => $teams[$j]['name']
                ];
            }
        }
        
        // Shuffle to randomize home/away assignments
        shuffle($matchups);
        
        return $matchups;
    }
    
    private function createGameSlots(string $startDate, string $endDate): array {
        $slots = [];
        $start = new DateTime($startDate);
        $end = new DateTime($endDate);
        
        // Calculate time slots per day
        $startTime = DateTime::createFromFormat('H:i', $this->startTime);
        $endTime = DateTime::createFromFormat('H:i', $this->endTime);
        $duration = new DateInterval('PT' . $this->gameDurationMinutes . 'M');
        
        $timeSlotsPerDay = floor(($endTime->getTimestamp() - $startTime->getTimestamp()) / ($this->gameDurationMinutes * 60));
        $timeSlotsPerDay = min($timeSlotsPerDay, $this->maxGamesPerDay);
        
        // Generate slots for each available day
        $current = clone $start;
        while ($current <= $end) {
            $dayOfWeek = (int)$current->format('w');
            
            if (in_array($dayOfWeek, $this->availableDays)) {
                $currentTime = clone $startTime;
                
                for ($slot = 0; $slot < $timeSlotsPerDay; $slot++) {
                    $slots[] = [
                        'date' => $current->format('Y-m-d'),
                        'datetime' => $current->format('Y-m-d') . ' ' . $currentTime->format('H:i:s'),
                        'day_of_week' => $dayOfWeek,
                        'slot_number' => $slot
                    ];
                    
                    $currentTime->add($duration);
                }
            }
            
            $current->add(new DateInterval('P1D'));
        }
        
        return $slots;
    }
    
    private function assignGamesToSlots(array $matchups, array $slots): array {
        $scheduledGames = [];
        $teamGameCounts = [];
        $teamDailyGames = [];
        
        // Initialize tracking arrays
        foreach ($matchups as $matchup) {
            $teamGameCounts[$matchup['home_team_id']] = 0;
            $teamGameCounts[$matchup['away_team_id']] = 0;
            $teamDailyGames[$matchup['home_team_id']] = [];
            $teamDailyGames[$matchup['away_team_id']] = [];
        }
        
        // Assign each matchup to a slot
        foreach ($matchups as $matchup) {
            $bestSlot = $this->findBestSlot($matchup, $slots, $teamGameCounts, $teamDailyGames);
            
            if ($bestSlot !== null) {
                $scheduledGames[] = [
                    'home_team_id' => $matchup['home_team_id'],
                    'away_team_id' => $matchup['away_team_id'],
                    'game_datetime' => $bestSlot['datetime'],
                    'home_team_name' => $matchup['home_team_name'],
                    'away_team_name' => $matchup['away_team_name']
                ];
                
                // Update tracking
                $teamGameCounts[$matchup['home_team_id']]++;
                $teamGameCounts[$matchup['away_team_id']]++;
                $teamDailyGames[$matchup['home_team_id']][$bestSlot['date']] = true;
                $teamDailyGames[$matchup['away_team_id']][$bestSlot['date']] = true;
                
                // Remove used slot
                $slots = array_filter($slots, function($slot) use ($bestSlot) {
                    return $slot['datetime'] !== $bestSlot['datetime'];
                });
            }
        }
        
        return $scheduledGames;
    }
    
    private function findBestSlot(array $matchup, array $slots, array $teamGameCounts, array $teamDailyGames): ?array {
        $homeTeamId = $matchup['home_team_id'];
        $awayTeamId = $matchup['away_team_id'];
        
        $bestSlot = null;
        $bestScore = -1;
        
        foreach ($slots as $slot) {
            $score = $this->calculateSlotScore($slot, $homeTeamId, $awayTeamId, $teamGameCounts, $teamDailyGames);
            
            if ($score > $bestScore) {
                $bestScore = $score;
                $bestSlot = $slot;
            }
        }
        
        return $bestSlot;
    }
    
    private function calculateSlotScore(array $slot, int $homeTeamId, int $awayTeamId, array $teamGameCounts, array $teamDailyGames): int {
        $score = 0;
        $date = $slot['date'];
        
        // Check if either team already has a game on this date
        if (isset($teamDailyGames[$homeTeamId][$date]) || isset($teamDailyGames[$awayTeamId][$date])) {
            return -1; // Invalid slot
        }
        
        // Prefer slots that balance game counts
        $homeGames = $teamGameCounts[$homeTeamId] ?? 0;
        $awayGames = $teamGameCounts[$awayTeamId] ?? 0;
        $score += 100 - abs($homeGames - $awayGames) * 10;
        
        // Prefer weekend games (Saturday=6, Sunday=0)
        if (in_array($slot['day_of_week'], [0, 6])) {
            $score += 20;
        }
        
        // Prefer evening games
        $hour = (int)date('H', strtotime($slot['datetime']));
        if ($hour >= 18 && $hour <= 21) {
            $score += 10;
        }
        
        // Prefer earlier slots in the tournament
        $score += 50 - $slot['slot_number'] * 5;
        
        return $score;
    }
    
    public function generatePreview(string $startDate, string $endDate, ?string $location = null): array {
        $teams = $this->teamManager->getApprovedTeams();
        
        if (count($teams) < 2) {
            return ['error' => 'At least 2 teams required to generate schedule'];
        }
        
        $matchups = $this->generateMatchups($teams);
        $gameSlots = $this->createGameSlots($startDate, $endDate);
        $scheduledGames = $this->assignGamesToSlots($matchups, $gameSlots);
        
        return [
            'total_teams' => count($teams),
            'total_matchups' => count($matchups),
            'available_slots' => count($gameSlots),
            'scheduled_games' => count($scheduledGames),
            'schedule' => $scheduledGames,
            'constraints' => [
                'max_games_per_day' => $this->maxGamesPerDay,
                'available_days' => $this->availableDays,
                'start_time' => $this->startTime,
                'end_time' => $this->endTime,
                'game_duration' => $this->gameDurationMinutes
            ]
        ];
    }
    
    public function clearExistingSchedule(): int {
        $stmt = $this->pdo->prepare('DELETE FROM games');
        $stmt->execute();
        return $stmt->rowCount();
    }
    
    public function getScheduleStatistics(): array {
        $stmt = $this->pdo->query("
            SELECT 
                COUNT(*) as total_games,
                COUNT(DISTINCT DATE(game_datetime)) as game_days,
                MIN(game_datetime) as first_game,
                MAX(game_datetime) as last_game
            FROM games
        ");
        $stats = $stmt->fetch();
        
        // Get team game counts
        $stmt = $this->pdo->query("
            SELECT 
                t.name as team_name,
                COUNT(g.id) as game_count
            FROM teams t
            LEFT JOIN games g ON (t.id = g.home_team_id OR t.id = g.away_team_id)
            WHERE t.status = 'approved'
            GROUP BY t.id, t.name
            ORDER BY game_count DESC
        ");
        $teamStats = $stmt->fetchAll();
        
        return [
            'total_games' => (int)$stats['total_games'],
            'game_days' => (int)$stats['game_days'],
            'first_game' => $stats['first_game'],
            'last_game' => $stats['last_game'],
            'team_stats' => $teamStats
        ];
    }
}
