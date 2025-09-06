<?php
require_once __DIR__ . '/Database.php';

class SettingsManager {
    private PDO $pdo;

    public function __construct() {
        $this->pdo = Database::getConnection();
    }

    public function getSetting(string $key, string $default = ''): string {
        $stmt = $this->pdo->prepare('SELECT value_text FROM settings WHERE key_name = ?');
        $stmt->execute([$key]);
        $result = $stmt->fetch();
        return $result ? $result['value_text'] : $default;
    }

    public function setSetting(string $key, string $value): void {
        $stmt = $this->pdo->prepare(
            'INSERT INTO settings (key_name, value_text) VALUES (?, ?) 
             ON DUPLICATE KEY UPDATE value_text = VALUES(value_text)'
        );
        $stmt->execute([$key, $value]);
    }

    public function getAllSettings(): array {
        $stmt = $this->pdo->query('SELECT key_name, value_text FROM settings');
        $settings = [];
        while ($row = $stmt->fetch()) {
            $settings[$row['key_name']] = $row['value_text'];
        }
        return $settings;
    }

    public function getMaxTeamSlots(): int {
        return (int)$this->getSetting('max_team_slots', '8');
    }

    public function setMaxTeamSlots(int $slots): void {
        $this->setSetting('max_team_slots', (string)$slots);
    }

    public function getLeagueTitle(): string {
        return $this->getSetting('league_title', 'Basketball League');
    }

    public function setLeagueTitle(string $title): void {
        $this->setSetting('league_title', $title);
    }

    public function getLeagueLogo(): string {
        return $this->getSetting('league_logo', '');
    }

    public function setLeagueLogo(string $logoPath): void {
        $this->setSetting('league_logo', $logoPath);
    }

    public function getApprovedTeamCount(): int {
        $stmt = $this->pdo->query("SELECT COUNT(*) as count FROM teams WHERE status = 'approved'");
        $result = $stmt->fetch();
        return (int)$result['count'];
    }

    public function canApproveTeam(): bool {
        return $this->getApprovedTeamCount() < $this->getMaxTeamSlots();
    }
}
