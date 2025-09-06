<?php
require_once __DIR__ . '/Database.php';

class ChatManager {
    private PDO $pdo;

    public function __construct() {
        $this->pdo = Database::getConnection();
    }

    public function sendMessage(int $teamId, int $userId, string $message, string $messageType = 'text', ?string $filePath = null): int {
        $stmt = $this->pdo->prepare('
            INSERT INTO team_chat_messages (team_id, user_id, message, message_type, file_path) 
            VALUES (?, ?, ?, ?, ?)
        ');
        $stmt->execute([$teamId, $userId, $message, $messageType, $filePath]);
        return Database::lastInsertId();
    }

    public function getTeamMessages(int $teamId, int $limit = 50, int $offset = 0): array {
        $stmt = $this->pdo->prepare('
            SELECT tcm.*, u.full_name as sender_name, u.role as sender_role
            FROM team_chat_messages tcm
            JOIN users u ON tcm.user_id = u.id
            WHERE tcm.team_id = ?
            ORDER BY tcm.created_at DESC
            LIMIT ? OFFSET ?
        ');
        $stmt->execute([$teamId, $limit, $offset]);
        return array_reverse($stmt->fetchAll());
    }

    public function getRecentMessages(int $teamId, int $limit = 10): array {
        return $this->getTeamMessages($teamId, $limit, 0);
    }

    public function uploadFile(int $teamId, int $userId, array $file): string {
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'application/pdf', 'text/plain'];
        if (!in_array($file['type'], $allowedTypes)) {
            throw new Exception('Invalid file type.');
        }

        $uploadDir = UPLOAD_DIR . '/chat';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = 'chat_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $extension;
        $filepath = $uploadDir . DIRECTORY_SEPARATOR . $filename;

        if (!move_uploaded_file($file['tmp_name'], $filepath)) {
            throw new Exception('Failed to upload file.');
        }

        return $filename;
    }

    public function deleteMessage(int $messageId, int $userId): bool {
        // Check if user owns the message
        $stmt = $this->pdo->prepare('SELECT user_id FROM team_chat_messages WHERE id = ?');
        $stmt->execute([$messageId]);
        $message = $stmt->fetch();
        
        if (!$message || $message['user_id'] != $userId) {
            return false;
        }

        $stmt = $this->pdo->prepare('DELETE FROM team_chat_messages WHERE id = ?');
        return $stmt->execute([$messageId]);
    }
}
