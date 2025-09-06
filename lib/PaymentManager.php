<?php
require_once __DIR__ . '/Database.php';

class PaymentManager {
    private PDO $pdo;

    public function __construct() {
        $this->pdo = Database::getConnection();
    }

    public function createPaymentPlan(array $data): int {
        $stmt = $this->pdo->prepare('
            INSERT INTO payment_plans (name, amount, description, is_active) 
            VALUES (?, ?, ?, ?)
        ');
        $stmt->execute([
            $data['name'],
            $data['amount'],
            $data['description'] ?? null,
            $data['is_active'] ?? true
        ]);
        return Database::lastInsertId();
    }

    public function getPaymentPlans(bool $activeOnly = true): array {
        $sql = 'SELECT * FROM payment_plans';
        if ($activeOnly) {
            $sql .= ' WHERE is_active = TRUE';
        }
        $sql .= ' ORDER BY created_at DESC';
        
        $stmt = $this->pdo->query($sql);
        return $stmt->fetchAll();
    }

    public function createTeamPayment(int $teamId, int $paymentPlanId, ?string $paymentMethod = null): int {
        $plan = $this->getPaymentPlan($paymentPlanId);
        if (!$plan) {
            throw new Exception('Payment plan not found');
        }

        $stmt = $this->pdo->prepare('
            INSERT INTO team_payments (team_id, payment_plan_id, amount, payment_method, status) 
            VALUES (?, ?, ?, ?, ?)
        ');
        $stmt->execute([
            $teamId,
            $paymentPlanId,
            $plan['amount'],
            $paymentMethod,
            'pending'
        ]);
        return Database::lastInsertId();
    }

    public function updatePaymentStatus(int $paymentId, string $status, ?string $transactionId = null): bool {
        $stmt = $this->pdo->prepare('
            UPDATE team_payments 
            SET status = ?, transaction_id = ?, paid_at = ?
            WHERE id = ?
        ');
        
        $paidAt = $status === 'paid' ? date('Y-m-d H:i:s') : null;
        
        return $stmt->execute([$status, $transactionId, $paidAt, $paymentId]);
    }

    public function getTeamPayments(int $teamId): array {
        $stmt = $this->pdo->prepare('
            SELECT tp.*, pp.name as plan_name, pp.description as plan_description
            FROM team_payments tp
            JOIN payment_plans pp ON tp.payment_plan_id = pp.id
            WHERE tp.team_id = ?
            ORDER BY tp.created_at DESC
        ');
        $stmt->execute([$teamId]);
        return $stmt->fetchAll();
    }

    public function getAllPayments(): array {
        $stmt = $this->pdo->query('
            SELECT tp.*, pp.name as plan_name, t.name as team_name, u.full_name as team_coach
            FROM team_payments tp
            JOIN payment_plans pp ON tp.payment_plan_id = pp.id
            JOIN teams t ON tp.team_id = t.id
            JOIN users u ON t.user_id = u.id
            ORDER BY tp.created_at DESC
        ');
        return $stmt->fetchAll();
    }

    public function getPaymentStats(): array {
        $stmt = $this->pdo->query('
            SELECT 
                COUNT(*) as total_payments,
                SUM(CASE WHEN status = "paid" THEN 1 ELSE 0 END) as paid_payments,
                SUM(CASE WHEN status = "pending" THEN 1 ELSE 0 END) as pending_payments,
                SUM(CASE WHEN status = "paid" THEN amount ELSE 0 END) as total_revenue,
                AVG(CASE WHEN status = "paid" THEN amount ELSE NULL END) as avg_payment
            FROM team_payments
        ');
        return $stmt->fetch() ?: [];
    }

    public function getPaymentPlan(int $planId): ?array {
        $stmt = $this->pdo->prepare('SELECT * FROM payment_plans WHERE id = ?');
        $stmt->execute([$planId]);
        return $stmt->fetch() ?: null;
    }

    public function isTeamPaymentComplete(int $teamId): bool {
        $stmt = $this->pdo->prepare('
            SELECT COUNT(*) as count 
            FROM team_payments 
            WHERE team_id = ? AND status = "paid"
        ');
        $stmt->execute([$teamId]);
        $result = $stmt->fetch();
        return (int)$result['count'] > 0;
    }

    public function getOutstandingPayments(): array {
        $stmt = $this->pdo->query('
            SELECT tp.*, pp.name as plan_name, t.name as team_name, u.full_name as team_coach
            FROM team_payments tp
            JOIN payment_plans pp ON tp.payment_plan_id = pp.id
            JOIN teams t ON tp.team_id = t.id
            JOIN users u ON t.user_id = u.id
            WHERE tp.status = "pending"
            ORDER BY tp.created_at ASC
        ');
        return $stmt->fetchAll();
    }

    public function processRefund(int $paymentId, string $reason): bool {
        $stmt = $this->pdo->prepare('
            UPDATE team_payments 
            SET status = "refunded", transaction_id = CONCAT(transaction_id, "_REFUND_", ?)
            WHERE id = ? AND status = "paid"
        ');
        return $stmt->execute([$reason, $paymentId]);
    }

    public function getRevenueReport(string $startDate, string $endDate): array {
        $stmt = $this->pdo->prepare('
            SELECT 
                DATE(paid_at) as payment_date,
                COUNT(*) as payment_count,
                SUM(amount) as daily_revenue
            FROM team_payments 
            WHERE status = "paid" 
            AND paid_at BETWEEN ? AND ?
            GROUP BY DATE(paid_at)
            ORDER BY payment_date ASC
        ');
        $stmt->execute([$startDate, $endDate]);
        return $stmt->fetchAll();
    }
}
