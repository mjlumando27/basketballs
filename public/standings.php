<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../lib/Auth.php';
require_once __DIR__ . '/../lib/StatsManager.php';

Auth::startSession();
Auth::checkSessionTimeout();

$statsManager = new StatsManager();
$standings = $statsManager->getTeamStandings();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>League Standings - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/public/css/style.css">
</head>
<body>
    <header class="header">
        <div class="container">
            <h1 class="logo"><?php echo APP_NAME; ?></h1>
            <nav class="nav">
                <a href="<?php echo BASE_URL; ?>/public/index.php" class="nav-link">Home</a>
                <a href="<?php echo BASE_URL; ?>/public/tournaments.php" class="nav-link">Tournaments</a>
                <a href="<?php echo BASE_URL; ?>/public/schedule.php" class="nav-link">Schedule</a>
                <a href="<?php echo BASE_URL; ?>/public/standings.php" class="nav-link">Standings</a>
                <a href="<?php echo BASE_URL; ?>/public/gallery.php" class="nav-link">Gallery</a>
                
                <?php if (Auth::isLoggedIn()): ?>
                    <?php if (Auth::isPlayer()): ?>
                        <a href="<?php echo BASE_URL; ?>/public/register.php" class="nav-link">Register Team</a>
                        <a href="<?php echo BASE_URL; ?>/public/manage_team.php" class="nav-link">My Team</a>
                    <?php endif; ?>
                    
                    <?php if (Auth::isAdmin()): ?>
                        <a href="<?php echo BASE_URL; ?>/public/admin/" class="nav-link">Admin Panel</a>
                    <?php endif; ?>
                    
                    <span class="user-info">Welcome, <?php echo htmlspecialchars(Auth::getCurrentUser()['full_name']); ?></span>
                    <a href="<?php echo BASE_URL; ?>/public/logout.php" class="nav-link">Logout</a>
                <?php else: ?>
                    <a href="<?php echo BASE_URL; ?>/public/login.php" class="nav-link">Login</a>
                    <a href="<?php echo BASE_URL; ?>/public/signup.php" class="nav-link">Sign Up</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main class="main">
        <div class="container">
            <div class="hero">
                <h2>📊 League Standings</h2>
                <p>Current team rankings based on win/loss records and performance.</p>
            </div>

            <?php if (empty($standings)): ?>
                <div class="alert alert-info">
                    <h3>No Standings Available</h3>
                    <p>Standings will appear here once teams start playing games.</p>
                </div>
            <?php else: ?>
                <div class="standings-container">
                    <div class="table-container">
                        <table class="table standings-table">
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
                                <?php foreach ($standings as $index => $team): ?>
                                <tr class="<?php echo $index < 3 ? 'top-team' : ''; ?>">
                                    <td class="rank">
                                        <?php if ($index === 0): ?>
                                            <span class="rank-icon">🥇</span>
                                        <?php elseif ($index === 1): ?>
                                            <span class="rank-icon">🥈</span>
                                        <?php elseif ($index === 2): ?>
                                            <span class="rank-icon">🥉</span>
                                        <?php else: ?>
                                            <span class="rank-number"><?php echo $index + 1; ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="team-name">
                                        <strong><?php echo htmlspecialchars($team['team_name']); ?></strong>
                                    </td>
                                    <td><?php echo htmlspecialchars($team['coach_name']); ?></td>
                                    <td class="stat"><?php echo $team['games_played']; ?></td>
                                    <td class="stat wins"><?php echo $team['wins']; ?></td>
                                    <td class="stat losses"><?php echo $team['losses']; ?></td>
                                    <td class="stat win-pct"><?php echo number_format($team['win_percentage'] * 100, 1); ?>%</td>
                                    <td class="stat"><?php echo $team['points_for']; ?></td>
                                    <td class="stat"><?php echo $team['points_against']; ?></td>
                                    <td class="stat <?php echo $team['point_differential'] > 0 ? 'positive' : ($team['point_differential'] < 0 ? 'negative' : ''); ?>">
                                        <?php echo $team['point_differential'] > 0 ? '+' : ''; ?><?php echo $team['point_differential']; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="standings-legend">
                        <h3>Legend</h3>
                        <ul>
                            <li><strong>GP:</strong> Games Played</li>
                            <li><strong>W:</strong> Wins</li>
                            <li><strong>L:</strong> Losses</li>
                            <li><strong>Win%:</strong> Win Percentage</li>
                            <li><strong>PF:</strong> Points For</li>
                            <li><strong>PA:</strong> Points Against</li>
                            <li><strong>Diff:</strong> Point Differential</li>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <footer class="footer">
        <div class="container">
            <p>&copy; 2024 <?php echo APP_NAME; ?>. All rights reserved.</p>
        </div>
    </footer>

    <style>
        .standings-container {
            display: grid;
            grid-template-columns: 1fr 300px;
            gap: 2rem;
            margin: 2rem 0;
        }

        .standings-table th {
            background: #1e3c72;
            color: white;
            text-align: center;
            font-weight: 600;
        }

        .standings-table td {
            text-align: center;
            padding: 0.75rem 0.5rem;
        }

        .standings-table .team-name {
            text-align: left;
        }

        .top-team {
            background: linear-gradient(135deg, #fff3cd, #ffeaa7);
        }

        .rank {
            font-weight: bold;
            font-size: 1.1rem;
        }

        .rank-icon {
            font-size: 1.5rem;
        }

        .rank-number {
            color: #666;
        }

        .stat {
            font-weight: 500;
        }

        .wins {
            color: #28a745;
        }

        .losses {
            color: #dc3545;
        }

        .win-pct {
            color: #1e3c72;
            font-weight: bold;
        }

        .positive {
            color: #28a745;
        }

        .negative {
            color: #dc3545;
        }

        .standings-legend {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 10px;
            height: fit-content;
        }

        .standings-legend h3 {
            margin-top: 0;
            color: #1e3c72;
        }

        .standings-legend ul {
            margin: 0;
            padding-left: 1.5rem;
        }

        .standings-legend li {
            margin: 0.5rem 0;
        }

        @media (max-width: 768px) {
            .standings-container {
                grid-template-columns: 1fr;
            }
            
            .standings-table {
                font-size: 0.9rem;
            }
            
            .standings-table th,
            .standings-table td {
                padding: 0.5rem 0.25rem;
            }
        }
    </style>
</body>
</html>
