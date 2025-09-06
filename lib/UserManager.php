<?php
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Auth.php';

class UserManager {
    private PDO $pdo;

    public function __construct() {
        $this->pdo = Database::getConnection();
    }

    public function createUser(array $userData): int {
        $stmt = $this->pdo->prepare(
            'INSERT INTO users (full_name, email, password_hash, role) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([
            $userData['full_name'],
            $userData['email'],
            Auth::hashPassword($userData['password']),
            $userData['role'] ?? 'player'
        ]);
        return Database::lastInsertId();
    }

    public function authenticateUser(string $email, string $password): ?array {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([strtolower($email)]);
        $user = $stmt->fetch();

        if ($user && Auth::verifyPassword($password, $user['password_hash'])) {
            return [
                'id' => (int)$user['id'],
                'full_name' => $user['full_name'],
                'email' => $user['email'],
                'role' => $user['role']
            ];
        }
        return null;
    }

    public function authenticateAdmin(string $email, string $password): ?array {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE email = ? AND role = ?');
        $stmt->execute([strtolower($email), 'admin']);
        $user = $stmt->fetch();

        if ($user && Auth::verifyPassword($password, $user['password_hash'])) {
            return [
                'id' => (int)$user['id'],
                'full_name' => $user['full_name'],
                'email' => $user['email'],
                'role' => $user['role']
            ];
        }
        return null;
    }

    public function getUserById(int $userId): ?array {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$userId]);
        return $stmt->fetch() ?: null;
    }

    public function emailExists(string $email): bool {
        $stmt = $this->pdo->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([strtolower($email)]);
        return $stmt->fetch() !== false;
    }

    public function validateUserData(array $data): array {
        $errors = [];

        if (empty($data['full_name'])) {
            $errors[] = 'Full name is required.';
        }

        if (empty($data['email']) || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Valid email is required.';
        } elseif ($this->emailExists($data['email'])) {
            $errors[] = 'Email already registered.';
        }

        if (empty($data['password']) || strlen($data['password']) < 6) {
            $errors[] = 'Password must be at least 6 characters.';
        }

        if (isset($data['confirm_password']) && $data['password'] !== $data['confirm_password']) {
            $errors[] = 'Passwords do not match.';
        }

        return $errors;
    }
}
