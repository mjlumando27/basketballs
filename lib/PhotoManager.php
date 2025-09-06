<?php
require_once __DIR__ . '/Database.php';

class PhotoManager {
    private PDO $pdo;

    public function __construct() {
        $this->pdo = Database::getConnection();
    }

    public function createAlbum(string $name, ?string $description = null, ?int $teamId = null, ?int $gameId = null, bool $isPublic = true): int {
        $stmt = $this->pdo->prepare('
            INSERT INTO photo_albums (name, description, team_id, game_id, is_public) 
            VALUES (?, ?, ?, ?, ?)
        ');
        $stmt->execute([$name, $description, $teamId, $gameId, $isPublic]);
        return Database::lastInsertId();
    }

    public function uploadPhoto(int $albumId, array $file, int $uploadedBy, ?string $caption = null): int {
        // Validate file
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!in_array($file['type'], $allowedTypes)) {
            throw new Exception('Invalid file type. Only JPEG, PNG, GIF, and WebP are allowed.');
        }

        // Create upload directory
        $uploadDir = UPLOAD_DIR . '/photos';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        // Generate unique filename
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = 'photo_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $extension;
        $filepath = $uploadDir . DIRECTORY_SEPARATOR . $filename;

        // Move uploaded file
        if (!move_uploaded_file($file['tmp_name'], $filepath)) {
            throw new Exception('Failed to upload file.');
        }

        // Save to database
        $stmt = $this->pdo->prepare('
            INSERT INTO photos (album_id, filename, original_name, caption, uploaded_by) 
            VALUES (?, ?, ?, ?, ?)
        ');
        $stmt->execute([$albumId, $filename, $file['name'], $caption, $uploadedBy]);
        return Database::lastInsertId();
    }

    public function getAlbums(?int $teamId = null, bool $publicOnly = false): array {
        $sql = '
            SELECT pa.*, t.name as team_name, g.game_datetime, u.full_name as created_by
            FROM photo_albums pa
            LEFT JOIN teams t ON pa.team_id = t.id
            LEFT JOIN games g ON pa.game_id = g.id
            LEFT JOIN users u ON t.user_id = u.id
            WHERE 1=1
        ';
        
        $params = [];
        
        if ($teamId) {
            $sql .= ' AND pa.team_id = ?';
            $params[] = $teamId;
        }
        
        if ($publicOnly) {
            $sql .= ' AND pa.is_public = TRUE';
        }
        
        $sql .= ' ORDER BY pa.created_at DESC';
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getAlbumPhotos(int $albumId): array {
        $stmt = $this->pdo->prepare('
            SELECT p.*, u.full_name as uploaded_by_name
            FROM photos p
            JOIN users u ON p.uploaded_by = u.id
            WHERE p.album_id = ?
            ORDER BY p.created_at DESC
        ');
        $stmt->execute([$albumId]);
        return $stmt->fetchAll();
    }

    public function getPhoto(int $photoId): ?array {
        $stmt = $this->pdo->prepare('
            SELECT p.*, pa.name as album_name, u.full_name as uploaded_by_name
            FROM photos p
            JOIN photo_albums pa ON p.album_id = pa.id
            JOIN users u ON p.uploaded_by = u.id
            WHERE p.id = ?
        ');
        $stmt->execute([$photoId]);
        return $stmt->fetch() ?: null;
    }

    public function deletePhoto(int $photoId, int $userId): bool {
        // Check if user has permission
        $photo = $this->getPhoto($photoId);
        if (!$photo || $photo['uploaded_by'] != $userId) {
            return false;
        }

        // Delete file
        $filepath = UPLOAD_DIR . '/photos/' . $photo['filename'];
        if (file_exists($filepath)) {
            unlink($filepath);
        }

        // Delete from database
        $stmt = $this->pdo->prepare('DELETE FROM photos WHERE id = ?');
        return $stmt->execute([$photoId]);
    }

    public function getPublicPhotos(int $limit = 20): array {
        $stmt = $this->pdo->prepare('
            SELECT p.*, pa.name as album_name, t.name as team_name
            FROM photos p
            JOIN photo_albums pa ON p.album_id = pa.id
            LEFT JOIN teams t ON pa.team_id = t.id
            WHERE pa.is_public = TRUE
            ORDER BY p.created_at DESC
            LIMIT ?
        ');
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }
}
