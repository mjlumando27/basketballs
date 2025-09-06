<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../lib/Auth.php';
require_once __DIR__ . '/../lib/TournamentManager.php';

Auth::startSession();
Auth::checkSessionTimeout();

$tournamentManager = new TournamentManager();
$tournaments = $tournamentManager->getAllTournaments();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tournaments - <?php echo APP_NAME; ?></title>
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
                <h2>🏆 Tournaments & Playoffs</h2>
                <p>Single and double elimination tournaments with championship tracking.</p>
            </div>

            <div class="tournaments-grid">
                <?php if (empty($tournaments)): ?>
                    <div class="alert alert-info">
                        <h3>No Tournaments Yet</h3>
                        <p>Tournaments will appear here once they are created by administrators.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($tournaments as $tournament): ?>
                        <div class="tournament-card">
                            <div class="tournament-header">
                                <h3><?php echo htmlspecialchars($tournament['name']); ?></h3>
                                <span class="tournament-type"><?php echo ucwords(str_replace('_', ' ', $tournament['type'])); ?></span>
                            </div>
                            
                            <div class="tournament-status status-<?php echo $tournament['status']; ?>">
                                <?php if ($tournament['status'] === 'upcoming'): ?>
                                    <span class="status-icon">⏰</span>
                                    <span class="status-text">Upcoming</span>
                                <?php elseif ($tournament['status'] === 'active'): ?>
                                    <span class="status-icon">🔥</span>
                                    <span class="status-text">Active</span>
                                <?php else: ?>
                                    <span class="status-icon">🏆</span>
                                    <span class="status-text">Completed</span>
                                <?php endif; ?>
                            </div>
                            
                            <div class="tournament-details">
                                <p><strong>Start Date:</strong> <?php echo date('M d, Y', strtotime($tournament['start_date'])); ?></p>
                                <?php if ($tournament['end_date']): ?>
                                    <p><strong>End Date:</strong> <?php echo date('M d, Y', strtotime($tournament['end_date'])); ?></p>
                                <?php endif; ?>
                                <p><strong>Max Teams:</strong> <?php echo $tournament['max_teams']; ?></p>
                            </div>
                            
                            <div class="tournament-actions">
                                <a href="<?php echo BASE_URL; ?>/public/tournament_bracket.php?id=<?php echo $tournament['id']; ?>" 
                                   class="btn btn-primary">View Bracket</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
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
        .tournaments-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 2rem;
            margin: 2rem 0;
        }

        .tournament-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            padding: 1.5rem;
            transition: transform 0.3s;
        }

        .tournament-card:hover {
            transform: translateY(-5px);
        }

        .tournament-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .tournament-header h3 {
            margin: 0;
            color: #1e3c72;
        }

        .tournament-type {
            background: #e9ecef;
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .tournament-status {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1rem;
            padding: 0.5rem;
            border-radius: 5px;
        }

        .tournament-status.status-upcoming {
            background: #fff3cd;
            color: #856404;
        }

        .tournament-status.status-active {
            background: #d4edda;
            color: #155724;
        }

        .tournament-status.status-completed {
            background: #d1ecf1;
            color: #0c5460;
        }

        .tournament-details p {
            margin: 0.5rem 0;
            color: #666;
        }

        .tournament-actions {
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid #e9ecef;
        }
    </style>
</body>
</html>
