<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../lib/Auth.php';

Auth::startSession();
Auth::checkSessionTimeout();

$user = Auth::getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?></title>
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
                <a href="<?php echo BASE_URL; ?>/public/live_scores.php" class="nav-link">Live Scores</a>
                <a href="<?php echo BASE_URL; ?>/public/standings.php" class="nav-link">Standings</a>
                <a href="<?php echo BASE_URL; ?>/public/gallery.php" class="nav-link">Gallery</a>
                <a href="<?php echo BASE_URL; ?>/public/poster.php" class="nav-link">Poster</a>
                
                <?php if ($user): ?>
                    <?php if (Auth::isPlayer()): ?>
                        <a href="<?php echo BASE_URL; ?>/public/register.php" class="nav-link">Register Team</a>
                        <a href="<?php echo BASE_URL; ?>/public/manage_team.php" class="nav-link">My Team</a>
                    <?php endif; ?>
                    
                    <?php if (Auth::isAdmin()): ?>
                        <a href="<?php echo BASE_URL; ?>/public/admin/" class="nav-link">Admin Panel</a>
                    <?php endif; ?>
                    
                    <span class="user-info">Welcome, <?php echo htmlspecialchars($user['full_name']); ?></span>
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
            <?php if (!$user): ?>
                <!-- Guest User Welcome -->
                <div class="hero">
                    <h2>Welcome to the Basketball League Management System</h2>
                    <p>Join the league, register your team, and compete in organized basketball tournaments!</p>
                    
                    <div class="cta-buttons">
                        <a href="<?php echo BASE_URL; ?>/public/signup.php" class="btn btn-primary">Join the League</a>
                        <a href="<?php echo BASE_URL; ?>/public/login.php" class="btn btn-secondary">Already a Member? Login</a>
                    </div>
                </div>

                <div class="features">
                    <div class="feature-card">
                        <h3>🏀 Team Registration</h3>
                        <p>Create your team with up to 12 players, upload team logo, and get ready to compete!</p>
                    </div>
                    <div class="feature-card">
                        <h3>📅 Game Schedules</h3>
                        <p>View upcoming games, track your team's progress, and never miss a match.</p>
                    </div>
                    <div class="feature-card">
                        <h3>🏆 Tournament Management</h3>
                        <p>Fair, automated scheduling ensures every team gets equal opportunities to play.</p>
                    </div>
                </div>

                <div class="info-section">
                    <h3>How It Works</h3>
                    <div class="steps">
                        <div class="step">
                            <div class="step-number">1</div>
                            <div class="step-content">
                                <h4>Sign Up</h4>
                                <p>Create your account to get started</p>
                            </div>
                        </div>
                        <div class="step">
                            <div class="step-number">2</div>
                            <div class="step-content">
                                <h4>Register Team</h4>
                                <p>Add your team details and players</p>
                            </div>
                        </div>
                        <div class="step">
                            <div class="step-number">3</div>
                            <div class="step-content">
                                <h4>Wait for Approval</h4>
                                <p>Admin will review and approve your team</p>
                            </div>
                        </div>
                        <div class="step">
                            <div class="step-number">4</div>
                            <div class="step-content">
                                <h4>Play Games</h4>
                                <p>Check schedule and compete in matches</p>
                            </div>
                        </div>
                    </div>
                </div>

            <?php elseif (Auth::isPlayer()): ?>
                <!-- Player Dashboard -->
                <?php
                require_once __DIR__ . '/../lib/TeamManager.php';
                $teamManager = new TeamManager();
                $team = $teamManager->getTeamByUserId($user['id']);
                $hasTeam = $team !== null;
                ?>
                
                <div class="hero">
                    <h2>Welcome back, <?php echo htmlspecialchars($user['full_name']); ?>!</h2>
                    <p>Manage your team and stay updated with the latest league information.</p>
                </div>

                <div class="dashboard">
                    <?php if (!$hasTeam): ?>
                        <!-- No Team Yet -->
                        <div class="alert alert-info">
                            <h3>🚀 Ready to Join the League?</h3>
                            <p>You haven't registered a team yet. Create your team to start competing!</p>
                            <a href="<?php echo BASE_URL; ?>/public/register.php" class="btn btn-primary">Register Your Team</a>
                        </div>
                    <?php else: ?>
                        <!-- Team Status Dashboard -->
                        <div class="status-cards">
                            <div class="status-card status-<?php echo $team['status']; ?>">
                                <h3>Team Status</h3>
                                <div class="status-indicator">
                                    <?php if ($team['status'] === 'approved'): ?>
                                        <span class="status-icon">✅</span>
                                        <span class="status-text">Approved & Ready to Play!</span>
                                    <?php elseif ($team['status'] === 'pending'): ?>
                                        <span class="status-icon">⏳</span>
                                        <span class="status-text">Pending Approval</span>
                                    <?php else: ?>
                                        <span class="status-icon">❌</span>
                                        <span class="status-text">Rejected</span>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($team['remarks'])): ?>
                                    <p class="remarks">Admin Note: <?php echo htmlspecialchars($team['remarks']); ?></p>
                                <?php endif; ?>
                            </div>

                            <div class="status-card">
                                <h3>Team Info</h3>
                                <p><strong>Team:</strong> <?php echo htmlspecialchars($team['name']); ?></p>
                                <p><strong>Coach:</strong> <?php echo htmlspecialchars($team['coach_name']); ?></p>
                                <p><strong>Players:</strong> <?php echo count($teamManager->getTeamPlayers($team['id'])); ?>/12</p>
                                <p><strong>Access Code:</strong> <code><?php echo htmlspecialchars($team['access_code']); ?></code></p>
                            </div>
                        </div>

                        <div class="quick-actions">
                            <h3>Quick Actions</h3>
                            <div class="action-buttons">
                                <a href="<?php echo BASE_URL; ?>/public/manage_team.php" class="btn btn-primary">
                                    <span class="btn-icon">⚙️</span>
                                    Manage Team
                                </a>
                                <a href="<?php echo BASE_URL; ?>/public/schedule.php" class="btn btn-secondary">
                                    <span class="btn-icon">📅</span>
                                    View Schedule
                                </a>
                                <a href="<?php echo BASE_URL; ?>/public/poster.php" class="btn btn-secondary">
                                    <span class="btn-icon">📋</span>
                                    League Poster
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

            <?php elseif (Auth::isAdmin()): ?>
                <!-- Admin Dashboard -->
                <?php
                require_once __DIR__ . '/../lib/TeamManager.php';
                require_once __DIR__ . '/../lib/GameManager.php';
                require_once __DIR__ . '/../lib/SettingsManager.php';
                
                $teamManager = new TeamManager();
                $gameManager = new GameManager();
                $settingsManager = new SettingsManager();
                
                $teams = $teamManager->getAllTeams();
                $pendingTeams = array_filter($teams, fn($t) => $t['status'] === 'pending');
                $approvedTeams = array_filter($teams, fn($t) => $t['status'] === 'approved');
                $games = $gameManager->getAllGames();
                $upcomingGames = $gameManager->getUpcomingGames();
                ?>
                
                <div class="hero">
                    <h2>Admin Dashboard</h2>
                    <p>Manage teams, schedule games, and oversee the basketball league.</p>
                </div>

                <div class="admin-stats">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo count($teams); ?></div>
                        <div class="stat-label">Total Teams</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo count($pendingTeams); ?></div>
                        <div class="stat-label">Pending Approval</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo count($approvedTeams); ?></div>
                        <div class="stat-label">Approved Teams</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo count($games); ?></div>
                        <div class="stat-label">Total Games</div>
                    </div>
                </div>

                <div class="admin-actions">
                    <h3>Quick Actions</h3>
                    <div class="action-grid">
                        <a href="<?php echo BASE_URL; ?>/public/admin/index.php" class="action-card">
                            <span class="action-icon">👥</span>
                            <h4>Manage Teams</h4>
                            <p>Approve/reject team registrations</p>
                        </a>
                        <a href="<?php echo BASE_URL; ?>/public/admin/schedule_generator.php" class="action-card">
                            <span class="action-icon">📅</span>
                            <h4>Generate Schedule</h4>
                            <p>Create automatic game schedules</p>
                        </a>
                        <a href="<?php echo BASE_URL; ?>/public/schedule.php" class="action-card">
                            <span class="action-icon">🏀</span>
                            <h4>View Games</h4>
                            <p>See all scheduled games</p>
                        </a>
                        <a href="<?php echo BASE_URL; ?>/public/poster.php" class="action-card">
                            <span class="action-icon">📋</span>
                            <h4>League Poster</h4>
                            <p>Generate printable poster</p>
                        </a>
                    </div>
                </div>

                <?php if (count($pendingTeams) > 0): ?>
                    <div class="alert alert-warning">
                        <h3>⚠️ Action Required</h3>
                        <p>You have <?php echo count($pendingTeams); ?> team(s) waiting for approval.</p>
                        <a href="<?php echo BASE_URL; ?>/public/admin/index.php" class="btn btn-primary">Review Teams</a>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </main>

    <footer class="footer">
        <div class="container">
            <p>&copy; 2024 <?php echo APP_NAME; ?>. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>