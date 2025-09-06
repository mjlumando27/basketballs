<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../lib/Auth.php';
require_once __DIR__ . '/../lib/GameManager.php';
require_once __DIR__ . '/../lib/LiveScoreManager.php';
require_once __DIR__ . '/../lib/StatsManager.php';

Auth::startSession();
Auth::checkSessionTimeout();

$gameManager = new GameManager();
$liveScoreManager = new LiveScoreManager();
$statsManager = new StatsManager();

// Get different types of games
$upcomingGames = $gameManager->getUpcomingGames();
$liveGames = $liveScoreManager->getAllLiveGames();
$recentGames = $gameManager->getRecentGames(10); // Get last 10 games

// Get game results for recent games
$gameResults = [];
foreach ($recentGames as $game) {
    $result = $statsManager->getGameResults($game['id']);
    if ($result) {
        $gameResults[$game['id']] = $result;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Game Schedule - <?php echo APP_NAME; ?></title>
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
                <h2>🏀 Game Schedule & Results</h2>
                <p>Live games, upcoming matches, and recent results.</p>
            </div>

            <!-- Live Games Section -->
            <?php if (!empty($liveGames)): ?>
                <div class="live-games-section">
                    <h3>🔥 Live Games</h3>
                    <div class="live-games-grid">
                        <?php foreach ($liveGames as $game): ?>
                            <div class="live-game-card">
                                <div class="game-header">
                                    <h4><?php echo htmlspecialchars($game['home_team_name']); ?> vs <?php echo htmlspecialchars($game['away_team_name']); ?></h4>
                                    <div class="live-badge">LIVE</div>
                                </div>
                                
                                <div class="score-display">
                                    <div class="team-score">
                                        <div class="team-name"><?php echo htmlspecialchars($game['home_team_name']); ?></div>
                                        <div class="score"><?php echo $game['home_score']; ?></div>
                                    </div>
                                    
                                    <div class="score-separator">-</div>
                                    
                                    <div class="team-score">
                                        <div class="team-name"><?php echo htmlspecialchars($game['away_team_name']); ?></div>
                                        <div class="score"><?php echo $game['away_score']; ?></div>
                                    </div>
                                </div>
                                
                                <div class="game-info">
                                    <div class="quarter">Q<?php echo $game['quarter']; ?></div>
                                    <?php if ($game['time_remaining']): ?>
                                        <div class="time-remaining"><?php echo htmlspecialchars($game['time_remaining']); ?></div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="game-time">
                                    <?php echo date('g:i A', strtotime($game['game_datetime'])); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Upcoming Games Section -->
            <div class="upcoming-games-section">
                <h3>📅 Upcoming Games</h3>
                <?php if (empty($upcomingGames)): ?>
                    <div class="alert alert-info">
                        <p>No upcoming games scheduled.</p>
                    </div>
                <?php else: ?>
                    <div class="games-list">
                        <?php foreach ($upcomingGames as $game): ?>
                            <div class="game-item">
                                <div class="game-teams">
                                    <strong><?php echo htmlspecialchars($game['home_name']); ?></strong> vs 
                                    <strong><?php echo htmlspecialchars($game['away_name']); ?></strong>
                                </div>
                                <div class="game-details">
                                    <div class="game-time">
                                        <?php echo date('M d, Y g:i A', strtotime($game['game_datetime'])); ?>
                                    </div>
                                    <?php if ($game['location']): ?>
                                        <div class="game-location">
                                            📍 <?php echo htmlspecialchars($game['location']); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Recent Games Section -->
            <div class="recent-games-section">
                <h3>📊 Recent Results</h3>
                <?php if (empty($recentGames)): ?>
                    <div class="alert alert-info">
                        <p>No recent games to display.</p>
                    </div>
                <?php else: ?>
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Date & Time</th>
                                    <th>Teams</th>
                                    <th>Score</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentGames as $game): ?>
                                    <tr>
                                        <td><?php echo date('M d, Y g:i A', strtotime($game['game_datetime'])); ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($game['home_name']); ?></strong> vs 
                                            <strong><?php echo htmlspecialchars($game['away_name']); ?></strong>
                                        </td>
                                        <td>
                                            <?php if (isset($gameResults[$game['id']])): ?>
                                                <span class="score-result">
                                                    <?php echo $gameResults[$game['id']]['home_score']; ?> - 
                                                    <?php echo $gameResults[$game['id']]['away_score']; ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="no-score">TBD</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (isset($gameResults[$game['id']])): ?>
                                                <span class="status status-completed">Completed</span>
                                            <?php else: ?>
                                                <span class="status status-scheduled">Scheduled</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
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
        .live-games-section {
            margin: 2rem 0;
        }

        .live-games-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 1.5rem;
            margin: 1rem 0;
        }

        .live-game-card {
            background: linear-gradient(135deg, #1e3c72, #2a5298);
            color: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(30, 60, 114, 0.3);
            position: relative;
            overflow: hidden;
        }

        .live-game-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #ff6b6b, #4ecdc4, #45b7d1, #96ceb4);
            animation: gradient 3s ease infinite;
        }

        @keyframes gradient {
            0%, 100% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
        }

        .game-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .game-header h4 {
            margin: 0;
            font-size: 1.2rem;
        }

        .live-badge {
            background: #dc3545;
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: bold;
            animation: blink 1s infinite;
        }

        @keyframes blink {
            0%, 50% { opacity: 1; }
            51%, 100% { opacity: 0.5; }
        }

        .score-display {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 2rem;
            margin: 2rem 0;
        }

        .team-score {
            text-align: center;
        }

        .team-name {
            font-size: 1rem;
            margin-bottom: 0.5rem;
            opacity: 0.9;
        }

        .score {
            font-size: 3rem;
            font-weight: bold;
            line-height: 1;
        }

        .score-separator {
            font-size: 2rem;
            font-weight: bold;
            opacity: 0.7;
        }

        .game-info {
            display: flex;
            justify-content: center;
            gap: 2rem;
            margin: 1rem 0;
        }

        .quarter, .time-remaining {
            background: rgba(255, 255, 255, 0.2);
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 500;
        }

        .game-time {
            text-align: center;
            opacity: 0.8;
            font-size: 0.9rem;
        }

        .upcoming-games-section,
        .recent-games-section {
            margin: 2rem 0;
        }

        .games-list {
            display: grid;
            gap: 1rem;
            margin: 1rem 0;
        }

        .game-item {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: transform 0.3s;
        }

        .game-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
        }

        .game-teams {
            font-size: 1.1rem;
            color: #1e3c72;
        }

        .game-details {
            text-align: right;
            color: #666;
        }

        .game-time {
            font-weight: 500;
            margin-bottom: 0.25rem;
        }

        .game-location {
            font-size: 0.9rem;
        }

        .score-result {
            font-weight: bold;
            color: #1e3c72;
        }

        .no-score {
            color: #666;
            font-style: italic;
        }

        .status {
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .status-completed {
            background: #d4edda;
            color: #155724;
        }

        .status-scheduled {
            background: #fff3cd;
            color: #856404;
        }

        @media (max-width: 768px) {
            .live-games-grid {
                grid-template-columns: 1fr;
            }
            
            .score-display {
                gap: 1rem;
            }
            
            .score {
                font-size: 2rem;
            }
            
            .game-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.5rem;
            }
            
            .game-details {
                text-align: left;
            }
        }

        @media (max-width: 480px) {
            .score {
                font-size: 1.5rem;
            }
            
            .score-separator {
                font-size: 1.5rem;
            }
        }
    </style>

    <script>
        // Auto-refresh page every 30 seconds for live updates
        setTimeout(function() {
            location.reload();
        }, 30000);
    </script>
</body>
</html>