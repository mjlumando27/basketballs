<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../lib/Auth.php';
require_once __DIR__ . '/../../lib/ReportManager.php';
require_once __DIR__ . '/../../lib/StatsManager.php';

Auth::startSession();
Auth::checkSessionTimeout();
Auth::requireAdmin();

$reportManager = new ReportManager();
$statsManager = new StatsManager();

$reportType = $_GET['type'] ?? 'overview';
$startDate = $_GET['start_date'] ?? date('Y-m-01'); // First day of current month
$endDate = $_GET['end_date'] ?? date('Y-m-d'); // Today

$reportData = [];

try {
    switch ($reportType) {
        case 'team_stats':
            $teamId = $_GET['team_id'] ?? null;
            if ($teamId) {
                $reportData = $reportManager->generateTeamStatsReport($teamId);
            }
            break;
        case 'standings':
            $reportData = $reportManager->generateLeagueStandingsReport();
            break;
        case 'financial':
            $reportData = $reportManager->generateFinancialReport($startDate, $endDate);
            break;
        case 'overview':
        default:
            $reportData = [
                'standings' => $reportManager->generateLeagueStandingsReport(),
                'top_scorers' => $statsManager->getTopPerformers('points', 5),
                'top_rebounders' => $statsManager->getTopPerformers('rebounds', 5),
                'top_assists' => $statsManager->getTopPerformers('assists', 5)
            ];
            break;
    }
} catch (Exception $e) {
    $error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Admin Panel</title>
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
                <a href="<?php echo BASE_URL; ?>/public/admin/">Admin Panel</a> > Reports
            </div>

            <div class="hero">
                <h2>📊 Advanced Reports</h2>
                <p>Generate detailed statistics and analytics reports.</p>
            </div>

            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <!-- Report Filters -->
            <div class="card">
                <h3>Report Filters</h3>
                <form method="GET" class="form">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="type">Report Type</label>
                            <select id="type" name="type" onchange="this.form.submit()">
                                <option value="overview" <?php echo $reportType === 'overview' ? 'selected' : ''; ?>>Overview</option>
                                <option value="standings" <?php echo $reportType === 'standings' ? 'selected' : ''; ?>>League Standings</option>
                                <option value="team_stats" <?php echo $reportType === 'team_stats' ? 'selected' : ''; ?>>Team Statistics</option>
                                <option value="financial" <?php echo $reportType === 'financial' ? 'selected' : ''; ?>>Financial Report</option>
                            </select>
                        </div>
                        
                        <?php if ($reportType === 'financial'): ?>
                            <div class="form-group">
                                <label for="start_date">Start Date</label>
                                <input type="date" id="start_date" name="start_date" value="<?php echo $startDate; ?>">
                            </div>
                            <div class="form-group">
                                <label for="end_date">End Date</label>
                                <input type="date" id="end_date" name="end_date" value="<?php echo $endDate; ?>">
                            </div>
                        <?php endif; ?>
                        
                        <div class="form-group">
                            <button type="submit" class="btn btn-primary">Generate Report</button>
                            <button type="button" class="btn btn-secondary" onclick="exportReport()">Export CSV</button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Report Content -->
            <div class="card">
                <h3>
                    <?php
                    $titles = [
                        'overview' => 'League Overview',
                        'standings' => 'League Standings',
                        'team_stats' => 'Team Statistics',
                        'financial' => 'Financial Report'
                    ];
                    echo $titles[$reportType] ?? 'Report';
                    ?>
                </h3>

                <?php if ($reportType === 'overview'): ?>
                    <!-- Overview Report -->
                    <div class="report-sections">
                        <div class="report-section">
                            <h4>Current Standings</h4>
                            <div class="table-container">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Rank</th>
                                            <th>Team</th>
                                            <th>W</th>
                                            <th>L</th>
                                            <th>Win%</th>
                                            <th>PF</th>
                                            <th>PA</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach (array_slice($reportData['standings'], 0, 10) as $index => $team): ?>
                                            <tr>
                                                <td><?php echo $index + 1; ?></td>
                                                <td><?php echo htmlspecialchars($team['team_name']); ?></td>
                                                <td><?php echo $team['wins']; ?></td>
                                                <td><?php echo $team['losses']; ?></td>
                                                <td><?php echo number_format($team['win_percentage'] * 100, 1); ?>%</td>
                                                <td><?php echo $team['points_for']; ?></td>
                                                <td><?php echo $team['points_against']; ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="report-section">
                            <h4>Top Scorers</h4>
                            <div class="table-container">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Player</th>
                                            <th>Team</th>
                                            <th>Total Points</th>
                                            <th>Avg Points</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($reportData['top_scorers'] as $player): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($player['full_name']); ?></td>
                                                <td><?php echo htmlspecialchars($player['team_name']); ?></td>
                                                <td><?php echo $player['total_points']; ?></td>
                                                <td><?php echo number_format($player['avg_points'], 1); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="report-section">
                            <h4>Top Rebounders</h4>
                            <div class="table-container">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Player</th>
                                            <th>Team</th>
                                            <th>Total Rebounds</th>
                                            <th>Avg Rebounds</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($reportData['top_rebounders'] as $player): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($player['full_name']); ?></td>
                                                <td><?php echo htmlspecialchars($player['team_name']); ?></td>
                                                <td><?php echo $player['total_rebounds']; ?></td>
                                                <td><?php echo number_format($player['avg_rebounds'], 1); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                <?php elseif ($reportType === 'standings'): ?>
                    <!-- Standings Report -->
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Rank</th>
                                    <th>Team</th>
                                    <th>Coach</th>
                                    <th>GP</th>
                                    <th>W</th>
                                    <th>L</th>
                                    <th>Win%</th>
                                    <th>PF</th>
                                    <th>PA</th>
                                    <th>Diff</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($reportData as $index => $team): ?>
                                    <tr>
                                        <td><?php echo $index + 1; ?></td>
                                        <td><?php echo htmlspecialchars($team['team_name']); ?></td>
                                        <td><?php echo htmlspecialchars($team['coach_name']); ?></td>
                                        <td><?php echo $team['games_played']; ?></td>
                                        <td><?php echo $team['wins']; ?></td>
                                        <td><?php echo $team['losses']; ?></td>
                                        <td><?php echo number_format($team['win_percentage'] * 100, 1); ?>%</td>
                                        <td><?php echo $team['points_for']; ?></td>
                                        <td><?php echo $team['points_against']; ?></td>
                                        <td><?php echo $team['point_differential']; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                <?php elseif ($reportType === 'financial'): ?>
                    <!-- Financial Report -->
                    <div class="financial-summary">
                        <div class="stats-grid">
                            <div class="stat-card">
                                <h4>Total Revenue</h4>
                                <div class="stat-value">$<?php echo number_format($reportData['summary']['total_revenue'] ?? 0, 2); ?></div>
                            </div>
                            <div class="stat-card">
                                <h4>Paid Revenue</h4>
                                <div class="stat-value">$<?php echo number_format($reportData['summary']['paid_revenue'] ?? 0, 2); ?></div>
                            </div>
                            <div class="stat-card">
                                <h4>Pending Revenue</h4>
                                <div class="stat-value">$<?php echo number_format($reportData['summary']['pending_revenue'] ?? 0, 2); ?></div>
                            </div>
                            <div class="stat-card">
                                <h4>Total Payments</h4>
                                <div class="stat-value"><?php echo $reportData['summary']['total_payments'] ?? 0; ?></div>
                            </div>
                        </div>

                        <h4>Payment Details</h4>
                        <div class="table-container">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Team</th>
                                        <th>Plan</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($reportData['payments'] as $payment): ?>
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
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                <?php else: ?>
                    <div class="alert alert-info">
                        <p>Select a report type to generate data.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <footer class="footer">
        <div class="container">
            <p>&copy; 2024 <?php echo APP_NAME; ?>. All rights reserved.</p>
        </div>
    </footer>

    <style>
        .report-sections {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 2rem;
            margin: 1rem 0;
        }

        .report-section {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 10px;
        }

        .report-section h4 {
            margin: 0 0 1rem 0;
            color: #1e3c72;
        }

        .financial-summary {
            margin: 1rem 0;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin: 1rem 0;
        }

        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }

        .stat-card h4 {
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
    </style>

    <script>
        function exportReport() {
            const params = new URLSearchParams(window.location.search);
            params.set('export', 'csv');
            window.location.href = '<?php echo BASE_URL; ?>/public/admin/export_report.php?' + params.toString();
        }
    </script>
</body>
</html>
