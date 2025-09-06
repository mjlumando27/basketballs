<?php
require_once __DIR__ . '/Database.php';

class NotificationManager {
    private PDO $pdo;

    public function __construct() {
        $this->pdo = Database::getConnection();
    }

    public function sendNotification(int $userId, string $type, string $title, string $message, ?int $teamId = null): int {
        $stmt = $this->pdo->prepare('
            INSERT INTO notifications (user_id, team_id, type, title, message) 
            VALUES (?, ?, ?, ?, ?)
        ');
        $stmt->execute([$userId, $teamId, $type, $title, $message]);
        return Database::lastInsertId();
    }

    public function sendTeamNotification(int $teamId, string $type, string $title, string $message): int {
        // Get all users associated with this team
        $stmt = $this->pdo->prepare('
            SELECT DISTINCT u.id FROM users u
            JOIN teams t ON u.id = t.user_id
            WHERE t.id = ?
        ');
        $stmt->execute([$teamId]);
        $users = $stmt->fetchAll();
        
        $notificationIds = [];
        foreach ($users as $user) {
            $notificationIds[] = $this->sendNotification($user['id'], $type, $title, $message, $teamId);
        }
        
        return count($notificationIds);
    }

    public function sendBroadcastNotification(string $type, string $title, string $message): int {
        // Send to all users
        $stmt = $this->pdo->query('SELECT id FROM users');
        $users = $stmt->fetchAll();
        
        $notificationIds = [];
        foreach ($users as $user) {
            $notificationIds[] = $this->sendNotification($user['id'], $type, $title, $message);
        }
        
        return count($notificationIds);
    }

    public function getUserNotifications(int $userId, bool $unreadOnly = false): array {
        $sql = '
            SELECT n.*, t.name as team_name
            FROM notifications n
            LEFT JOIN teams t ON n.team_id = t.id
            WHERE n.user_id = ?
        ';
        
        if ($unreadOnly) {
            $sql .= ' AND n.is_read = FALSE';
        }
        
        $sql .= ' ORDER BY n.created_at DESC';
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public function markAsRead(int $notificationId, int $userId): bool {
        $stmt = $this->pdo->prepare('
            UPDATE notifications 
            SET is_read = TRUE 
            WHERE id = ? AND user_id = ?
        ');
        return $stmt->execute([$notificationId, $userId]);
    }

    public function markAllAsRead(int $userId): bool {
        $stmt = $this->pdo->prepare('
            UPDATE notifications 
            SET is_read = TRUE 
            WHERE user_id = ? AND is_read = FALSE
        ');
        return $stmt->execute([$userId]);
    }

    public function getUnreadCount(int $userId): int {
        $stmt = $this->pdo->prepare('
            SELECT COUNT(*) as count 
            FROM notifications 
            WHERE user_id = ? AND is_read = FALSE
        ');
        $stmt->execute([$userId]);
        $result = $stmt->fetch();
        return (int)$result['count'];
    }

    public function createTeamAnnouncement(int $teamId, string $title, string $content, bool $isPublic = false): int {
        $stmt = $this->pdo->prepare('
            INSERT INTO team_announcements (team_id, title, content, is_public) 
            VALUES (?, ?, ?, ?)
        ');
        $stmt->execute([$teamId, $title, $content, $isPublic]);
        return Database::lastInsertId();
    }

    public function getTeamAnnouncements(?int $teamId = null, bool $publicOnly = false): array {
        $sql = '
            SELECT ta.*, t.name as team_name, u.full_name as author_name
            FROM team_announcements ta
            JOIN teams t ON ta.team_id = t.id
            JOIN users u ON t.user_id = u.id
            WHERE 1=1
        ';
        
        $params = [];
        
        if ($teamId) {
            $sql .= ' AND ta.team_id = ?';
            $params[] = $teamId;
        }
        
        if ($publicOnly) {
            $sql .= ' AND ta.is_public = TRUE';
        }
        
        $sql .= ' ORDER BY ta.created_at DESC';
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function notifyGameUpdate(int $gameId, string $updateType, string $message): void {
        // Get game details
        $stmt = $this->pdo->prepare('
            SELECT g.*, ht.name as home_team_name, at.name as away_team_name,
                   ht.user_id as home_team_user_id, at.user_id as away_team_user_id
            FROM games g
            JOIN teams ht ON g.home_team_id = ht.id
            JOIN teams at ON g.away_team_id = at.id
            WHERE g.id = ?
        ');
        $stmt->execute([$gameId]);
        $game = $stmt->fetch();
        
        if (!$game) return;
        
        $title = "Game Update: {$game['home_team_name']} vs {$game['away_team_name']}";
        
        // Notify home team
        if ($game['home_team_user_id']) {
            $this->sendNotification(
                $game['home_team_user_id'],
                'game_update',
                $title,
                $message,
                $game['home_team_id']
            );
        }
        
        // Notify away team
        if ($game['away_team_user_id']) {
            $this->sendNotification(
                $game['away_team_user_id'],
                'game_update',
                $title,
                $message,
                $game['away_team_id']
            );
        }
    }

    public function notifyPaymentReminder(int $teamId, float $amount, string $dueDate): void {
        $stmt = $this->pdo->prepare('SELECT name FROM teams WHERE id = ?');
        $stmt->execute([$teamId]);
        $team = $stmt->fetch();
        
        if (!$team) return;
        
        $title = "Payment Reminder - {$team['name']}";
        $message = "Your team registration fee of $" . number_format($amount, 2) . " is due by $dueDate. Please make payment to maintain your team's active status.";
        
        $this->sendTeamNotification($teamId, 'payment_reminder', $title, $message);
    }

    public function notifyTournamentUpdate(int $tournamentId, string $updateType, string $message): void {
        // Get all teams in tournament
        $stmt = $this->pdo->prepare('
            SELECT DISTINCT t.user_id, t.id as team_id, t.name as team_name
            FROM tournament_teams tt
            JOIN teams t ON tt.team_id = t.id
            WHERE tt.tournament_id = ?
        ');
        $stmt->execute([$tournamentId]);
        $teams = $stmt->fetchAll();
        
        foreach ($teams as $team) {
            if ($team['user_id']) {
                $this->sendNotification(
                    $team['user_id'],
                    'tournament_update',
                    "Tournament Update",
                    $message,
                    $team['team_id']
                );
            }
        }
    }
}
