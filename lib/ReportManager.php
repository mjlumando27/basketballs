<?php
require_once __DIR__ . '/Database.php';

class ReportManager {
    private PDO $pdo;

    public function __construct() {
        $this->pdo = Database::getConnection();
    }

    public function generateTeamStatsReport(int $teamId): array {
        $stmt = $this->pdo->prepare('
            SELECT 
                t.name as team_name,
                ts.games_played,
                ts.wins,
                ts.losses,
                ts.points_for,
                ts.points_against,
                ts.point_differential,
                ts.win_percentage,
                ts.rank
            FROM teams t
            LEFT JOIN team_standings ts ON t.id = ts.team_id
            WHERE t.id = ?
        ');
        $stmt->execute([$teamId]);
        $teamStats = $stmt->fetch();

        // Get player stats
        $stmt = $this->pdo->prepare('
            SELECT 
                p.full_name,
                p.jersey_number,
                COUNT(ps.id) as games_played,
                SUM(ps.points) as total_points,
                AVG(ps.points) as avg_points,
                SUM(ps.rebounds) as total_rebounds,
                AVG(ps.rebounds) as avg_rebounds,
                SUM(ps.assists) as total_assists,
                AVG(ps.assists) as avg_assists
            FROM players p
            LEFT JOIN player_stats ps ON p.id = ps.player_id
            WHERE p.team_id = ?
            GROUP BY p.id, p.full_name, p.jersey_number
            ORDER BY total_points DESC
        ');
        $stmt->execute([$teamId]);
        $playerStats = $stmt->fetchAll();

        return [
            'team' => $teamStats,
            'players' => $playerStats,
            'generated_at' => date('Y-m-d H:i:s')
        ];
    }

    public function generateLeagueStandingsReport(): array {
        $stmt = $this->pdo->query('
            SELECT 
                ts.*,
                t.name as team_name,
                t.coach_name
            FROM team_standings ts
            JOIN teams t ON ts.team_id = t.id
            WHERE t.status = "approved"
            ORDER BY ts.win_percentage DESC, ts.point_differential DESC
        ');
        return $stmt->fetchAll();
    }

    public function generatePlayerPerformanceReport(int $playerId): array {
        $stmt = $this->pdo->prepare('
            SELECT 
                p.full_name,
                p.jersey_number,
                t.name as team_name,
                COUNT(ps.id) as games_played,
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
                SUM(ps.field_goals_made) as total_fg_made,
                SUM(ps.field_goals_attempted) as total_fg_attempted,
                CASE 
                    WHEN SUM(ps.field_goals_attempted) > 0 
                    THEN (SUM(ps.field_goals_made) / SUM(ps.field_goals_attempted)) * 100 
                    ELSE 0 
                END as fg_percentage
            FROM players p
            JOIN teams t ON p.team_id = t.id
            LEFT JOIN player_stats ps ON p.id = ps.player_id
            WHERE p.id = ?
            GROUP BY p.id, p.full_name, p.jersey_number, t.name
        ');
        $stmt->execute([$playerId]);
        return $stmt->fetch() ?: [];
    }

    public function generateGameSummaryReport(int $gameId): array {
        $stmt = $this->pdo->prepare('
            SELECT 
                g.*,
                gr.home_score,
                gr.away_score,
                gr.status as game_status,
                ht.name as home_team_name,
                at.name as away_team_name
            FROM games g
            LEFT JOIN game_results gr ON g.id = gr.game_id
            JOIN teams ht ON g.home_team_id = ht.id
            JOIN teams at ON g.away_team_id = at.id
            WHERE g.id = ?
        ');
        $stmt->execute([$gameId]);
        $game = $stmt->fetch();

        // Get top performers
        $stmt = $this->pdo->prepare('
            SELECT 
                p.full_name,
                p.jersey_number,
                ps.points,
                ps.rebounds,
                ps.assists,
                t.name as team_name
            FROM player_stats ps
            JOIN players p ON ps.player_id = p.id
            JOIN teams t ON p.team_id = t.id
            WHERE ps.game_id = ?
            ORDER BY ps.points DESC
            LIMIT 5
        ');
        $stmt->execute([$gameId]);
        $topPerformers = $stmt->fetchAll();

        return [
            'game' => $game,
            'top_performers' => $topPerformers,
            'generated_at' => date('Y-m-d H:i:s')
        ];
    }

    public function generateFinancialReport(string $startDate, string $endDate): array {
        $stmt = $this->pdo->prepare('
            SELECT 
                COUNT(*) as total_payments,
                SUM(amount) as total_revenue,
                AVG(amount) as avg_payment,
                SUM(CASE WHEN status = "paid" THEN amount ELSE 0 END) as paid_revenue,
                SUM(CASE WHEN status = "pending" THEN amount ELSE 0 END) as pending_revenue
            FROM team_payments
            WHERE created_at BETWEEN ? AND ?
        ');
        $stmt->execute([$startDate, $endDate]);
        $summary = $stmt->fetch();

        $stmt = $this->pdo->prepare('
            SELECT 
                tp.*,
                pp.name as plan_name,
                t.name as team_name,
                u.full_name as team_coach
            FROM team_payments tp
            JOIN payment_plans pp ON tp.payment_plan_id = pp.id
            JOIN teams t ON tp.team_id = t.id
            JOIN users u ON t.user_id = u.id
            WHERE tp.created_at BETWEEN ? AND ?
            ORDER BY tp.created_at DESC
        ');
        $stmt->execute([$startDate, $endDate]);
        $payments = $stmt->fetchAll();

        return [
            'summary' => $summary,
            'payments' => $payments,
            'period' => ['start' => $startDate, 'end' => $endDate],
            'generated_at' => date('Y-m-d H:i:s')
        ];
    }

    public function exportToCSV(array $data, string $filename): string {
        $filepath = UPLOAD_DIR . '/reports/' . $filename;
        
        if (!is_dir(dirname($filepath))) {
            mkdir(dirname($filepath), 0777, true);
        }

        $file = fopen($filepath, 'w');
        
        if (!empty($data)) {
            // Write headers
            fputcsv($file, array_keys($data[0]));
            
            // Write data
            foreach ($data as $row) {
                fputcsv($file, $row);
            }
        }
        
        fclose($file);
        return $filepath;
    }

    public function getReportTemplates(): array {
        $stmt = $this->pdo->query('SELECT * FROM report_templates WHERE is_active = TRUE ORDER BY name ASC');
        return $stmt->fetchAll();
    }
}
