<?php
require_once __DIR__ . '/Database.php';

class Auth {
    public static function startSession(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public static function getCurrentUser(): ?array {
        self::startSession();
        return $_SESSION['user'] ?? null;
    }

    public static function isLoggedIn(): bool {
        return self::getCurrentUser() !== null;
    }

    public static function isAdmin(): bool {
        $user = self::getCurrentUser();
        return $user && ($user['role'] ?? '') === 'admin';
    }

    public static function isPlayer(): bool {
        $user = self::getCurrentUser();
        return $user && ($user['role'] ?? '') === 'player';
    }

    public static function requireLogin(): void {
        if (!self::isLoggedIn()) {
            header('Location: ' . BASE_URL . '/public/login.php');
            exit;
        }
    }

    public static function requireAdmin(): void {
        if (!self::isAdmin()) {
            header('Location: ' . BASE_URL . '/public/admin/login.php');
            exit;
        }
    }

    public static function requirePlayer(): void {
        if (!self::isPlayer()) {
            header('Location: ' . BASE_URL . '/public/login.php');
            exit;
        }
    }

    public static function login(array $user): void {
        self::startSession();
        $_SESSION['user'] = $user;
        $_SESSION['last_activity'] = time();
    }

    public static function logout(): void {
        self::startSession();
        $_SESSION = [];
        session_destroy();
    }

    public static function checkSessionTimeout(): void {
        self::startSession();
        if (isset($_SESSION['last_activity']) && 
            (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT)) {
            self::logout();
            header('Location: ' . BASE_URL . '/public/login.php?timeout=1');
            exit;
        }
        $_SESSION['last_activity'] = time();
    }

    public static function hashPassword(string $password): string {
        return password_hash($password, PASSWORD_DEFAULT);
    }

    public static function verifyPassword(string $password, string $hash): bool {
        return password_verify($password, $hash);
    }

    public static function generateAccessCode(int $teamId): string {
        return 'T' . str_pad((string)$teamId, 6, '0', STR_PAD_LEFT);
    }
}
