<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../lib/Auth.php';
require_once __DIR__ . '/../lib/TeamManager.php';
require_once __DIR__ . '/../lib/GameManager.php';
require_once __DIR__ . '/../lib/SettingsManager.php';

Auth::startSession();
Auth::checkSessionTimeout();

$teamManager = new TeamManager();
$gameManager = new GameManager();
$settingsManager = new SettingsManager();

$teams = $teamManager->getApprovedTeams();
$games = $gameManager->getAllGames();
$leagueTitle = $settingsManager->getLeagueTitle();
$leagueLogo = $settingsManager->getLeagueLogo();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>League Poster - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/public/css/style.css">
    <style>
        .poster {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            max-width: 1000px;
            margin: 0 auto;
        }
        
        .poster-header {
            text-align: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 3px solid #1e3c72;
        }
        
        .poster-header h1 {
            color: #1e3c72;
            font-size: 2.5rem;
            margin: 0;
        }
        
        .league-logo {
            max-height: 80px;
            margin-bottom: 1rem;
        }
        
        .teams-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .team-card {
            border: 2px solid #e9ecef;
            border-radius: 8px;
            padding: 1rem;
            text-align: center;
            background: #f8f9fa;
        }
        
        .team-logo {
            max-height: 60px;
            margin-bottom: 0.5rem;
        }
        
        .team-name {
            font-weight: bold;
            color: #1e3c72;
        }
        
        .schedule-section h2 {
            color: #1e3c72;
            border-bottom: 2px solid #e9ecef;
            padding-bottom: 0.5rem;
            margin-bottom: 1rem;
        }
        
        .print-button {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
        }
        
        @media print {
            .print-button,
            .header,
            .footer {
                display: none !important;
            }
            
            .poster {
                box-shadow: none;
                margin: 0;
                padding: 1rem;
            }
            
            body {
                background: white;
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="container">
            <h1 class="logo"><?php echo APP_NAME; ?></h1>
            <nav class="nav">
                <a href="<?php echo BASE_URL; ?>/public/index.php" class="nav-link">Home</a>
                <a href="<?php echo BASE_URL; ?>/public/schedule.php" class="nav-link">Schedule</a>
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
            <button class="btn btn-primary print-button" onclick="window.print()">Print / Save as PDF</button>
            
            <div class="poster">
                <div class="poster-header">
                    <?php if (!empty($leagueLogo)): ?>
                        <img src="<?php echo UPLOAD_URL . '/' . htmlspecialchars($leagueLogo); ?>" 
                             alt="League Logo" class="league-logo">
                    <?php endif; ?>
                    <h1><?php echo htmlspecialchars($leagueTitle); ?></h1>
                    <p style="color: #666; margin: 0;">Official Team Roster & Schedule</p>
                </div>

                <div class="teams-section">
                    <h2>Participating Teams</h2>
                    <?php if (empty($teams)): ?>
                        <p style="text-align: center; color: #666; font-style: italic;">No teams registered yet.</p>
                    <?php else: ?>
                        <div class="teams-grid">
                            <?php foreach ($teams as $team): ?>
                            <div class="team-card">
                                <?php if (!empty($team['logo_path'])): ?>
                                    <img src="<?php echo UPLOAD_URL . '/' . htmlspecialchars($team['logo_path']); ?>" 
                                         alt="<?php echo htmlspecialchars($team['name']); ?> logo" class="team-logo">
                                <?php endif; ?>
                                <div class="team-name"><?php echo htmlspecialchars($team['name']); ?></div>
                                <div style="font-size: 0.9rem; color: #666;">Coach: <?php echo htmlspecialchars($team['coach_name']); ?></div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="schedule-section">
                    <h2>Game Schedule</h2>
                    <?php if (empty($games)): ?>
                        <p style="text-align: center; color: #666; font-style: italic;">No games scheduled yet.</p>
                    <?php else: ?>
                        <div class="table-container">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Date & Time</th>
                                        <th>Match</th>
                                        <th>Location</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($games as $game): ?>
                                    <tr>
                                        <td><?php echo date('M d, Y g:i A', strtotime($game['game_datetime'])); ?></td>
                                        <td><strong><?php echo htmlspecialchars($game['home_name']); ?></strong> vs <strong><?php echo htmlspecialchars($game['away_name']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($game['location'] ?? 'TBD'); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <footer class="footer">
        <div class="container">
            <p>&copy; 2024 <?php echo APP_NAME; ?>. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>