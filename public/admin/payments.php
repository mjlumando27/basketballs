<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../lib/Auth.php';
require_once __DIR__ . '/../../lib/PaymentManager.php';

Auth::startSession();
Auth::checkSessionTimeout();
Auth::requireAdmin();

$paymentManager = new PaymentManager();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create_plan'])) {
        $data = [
            'name' => $_POST['name'],
            'amount' => (float)$_POST['amount'],
            'description' => $_POST['description'],
            'is_active' => isset($_POST['is_active'])
        ];
        
        try {
            $paymentManager->createPaymentPlan($data);
            $success = "Payment plan created successfully!";
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }
    
    if (isset($_POST['update_payment_status'])) {
        try {
            $paymentManager->updatePaymentStatus(
                $_POST['payment_id'],
                $_POST['status'],
                $_POST['transaction_id'] ?: null
            );
            $success = "Payment status updated successfully!";
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }
}

$paymentPlans = $paymentManager->getPaymentPlans(false);
$allPayments = $paymentManager->getAllPayments();
$paymentStats = $paymentManager->getPaymentStats();
$outstandingPayments = $paymentManager->getOutstandingPayments();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Management - Admin Panel</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/public/css/style.css">
</head>
<body>
    <header class="header">
        <div class="container">
            <h1 class="logo"><?php echo APP_NAME; ?> - Admin</h1>
            <nav class="nav">
                <a href="<?php echo BASE_URL; ?>/public/admin/" class="nav-link">Dashboard</a>
                <a href="<?php echo BASE_URL; ?>/public/admin/tournaments.php" class="nav-link">Tournaments</a>
                <a href="<?php echo BASE_URL; ?>/public/admin/teams.php" class="nav-link">Teams</a>
                <a href="<?php echo BASE_URL; ?>/public/admin/games.php" class="nav-link">Games</a>
                <a href="<?php echo BASE_URL; ?>/public/admin/payments.php" class="nav-link">Payments</a>
                <a href="<?php echo BASE_URL; ?>/public/admin/reports.php" class="nav-link">Reports</a>
                <a href="<?php echo BASE_URL; ?>/public/logout.php" class="nav-link">Logout</a>
            </nav>
        </div>
    </header>

    <main class="main">
        <div class="container">
            <div class="breadcrumb">
                <a href="<?php echo BASE_URL; ?>/public/admin/">Admin Panel</a> > Payments
            </div>

            <div class="hero">
                <h2>💳 Payment Management</h2>
                <p>Manage payment plans, track payments, and handle financial transactions.</p>
            </div>

            <?php if (isset($success)): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <!-- Payment Statistics -->
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Total Revenue</h3>
                    <div class="stat-value">$<?php echo number_format($paymentStats['total_revenue'] ?? 0, 2); ?></div>
                </div>
                <div class="stat-card">
                    <h3>Paid Payments</h3>
                    <div class="stat-value"><?php echo $paymentStats['paid_payments'] ?? 0; ?></div>
                </div>
                <div class="stat-card">
                    <h3>Pending Payments</h3>
                    <div class="stat-value"><?php echo $paymentStats['pending_payments'] ?? 0; ?></div>
                </div>
                <div class="stat-card">
                    <h3>Average Payment</h3>
                    <div class="stat-value">$<?php echo number_format($paymentStats['avg_payment'] ?? 0, 2); ?></div>
                </div>
            </div>

            <!-- Create Payment Plan -->
            <div class="card">
                <h3>Create Payment Plan</h3>
                <form method="POST" class="form">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="name">Plan Name</label>
                            <input type="text" id="name" name="name" required>
                        </div>
                        <div class="form-group">
                            <label for="amount">Amount ($)</label>
                            <input type="number" id="amount" name="amount" step="0.01" min="0" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" rows="3"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="is_active" checked>
                            Active
                        </label>
                    </div>
                    
                    <button type="submit" name="create_plan" class="btn btn-primary">Create Plan</button>
                </form>
            </div>

            <!-- Payment Plans -->
            <div class="card">
                <h3>Payment Plans</h3>
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Amount</th>
                                <th>Description</th>
                                <th>Status</th>
                                <th>Created</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($paymentPlans as $plan): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($plan['name']); ?></td>
                                    <td>$<?php echo number_format($plan['amount'], 2); ?></td>
                                    <td><?php echo htmlspecialchars($plan['description'] ?? ''); ?></td>
                                    <td>
                                        <span class="status status-<?php echo $plan['is_active'] ? 'active' : 'inactive'; ?>">
                                            <?php echo $plan['is_active'] ? 'Active' : 'Inactive'; ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($plan['created_at'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Outstanding Payments -->
            <?php if (!empty($outstandingPayments)): ?>
                <div class="card">
                    <h3>Outstanding Payments</h3>
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Team</th>
                                    <th>Plan</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Created</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($outstandingPayments as $payment): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($payment['team_name']); ?></td>
                                        <td><?php echo htmlspecialchars($payment['plan_name']); ?></td>
                                        <td>$<?php echo number_format($payment['amount'], 2); ?></td>
                                        <td>
                                            <span class="status status-<?php echo $payment['status']; ?>">
                                                <?php echo ucfirst($payment['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('M d, Y', strtotime($payment['created_at'])); ?></td>
                                        <td>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="payment_id" value="<?php echo $payment['id']; ?>">
                                                <select name="status" onchange="this.form.submit()">
                                                    <option value="pending" <?php echo $payment['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                    <option value="paid" <?php echo $payment['status'] === 'paid' ? 'selected' : ''; ?>>Paid</option>
                                                    <option value="failed" <?php echo $payment['status'] === 'failed' ? 'selected' : ''; ?>>Failed</option>
                                                    <option value="refunded" <?php echo $payment['status'] === 'refunded' ? 'selected' : ''; ?>>Refunded</option>
                                                </select>
                                                <input type="hidden" name="transaction_id" value="">
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>

            <!-- All Payments -->
            <div class="card">
                <h3>All Payments</h3>
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Team</th>
                                <th>Plan</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Payment Method</th>
                                <th>Transaction ID</th>
                                <th>Paid Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($allPayments as $payment): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($payment['team_name']); ?></td>
                                    <td><?php echo htmlspecialchars($payment['plan_name']); ?></td>
                                    <td>$<?php echo number_format($payment['amount'], 2); ?></td>
                                    <td>
                                        <span class="status status-<?php echo $payment['status']; ?>">
                                            <?php echo ucfirst($payment['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($payment['payment_method'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($payment['transaction_id'] ?? 'N/A'); ?></td>
                                    <td><?php echo $payment['paid_at'] ? date('M d, Y', strtotime($payment['paid_at'])) : 'N/A'; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <footer class="footer">
        <div class="container">
            <p>&copy; 2024 <?php echo APP_NAME; ?>. All rights reserved.</p>
        </div>
    </footer>

    <style>
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin: 2rem 0;
        }

        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }

        .stat-card h3 {
            margin: 0 0 0.5rem 0;
            color: #666;
            font-size: 0.9rem;
        }

        .stat-value {
            font-size: 2rem;
            font-weight: bold;
            color: #1e3c72;
        }

        .status {
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-paid {
            background: #d4edda;
            color: #155724;
        }

        .status-failed {
            background: #f8d7da;
            color: #721c24;
        }

        .status-refunded {
            background: #d1ecf1;
            color: #0c5460;
        }

        .status-active {
            background: #d4edda;
            color: #155724;
        }

        .status-inactive {
            background: #f8d7da;
            color: #721c24;
        }

        .checkbox-label {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
        }
    </style>
</body>
</html>
