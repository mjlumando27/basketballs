<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../lib/Auth.php';
require_once __DIR__ . '/../../lib/TournamentManager.php';

Auth::startSession();
Auth::checkSessionTimeout();
Auth::requireAdmin();

$tournamentManager = new TournamentManager();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create_tournament'])) {
        $data = [
            'name' => $_POST['name'],
            'type' => $_POST['type'],
            'start_date' => $_POST['start_date'],
            'end_date' => $_POST['end_date'] ?: null,
            'max_teams' => (int)$_POST['max_teams']
        ];
        
        try {
            $tournamentId = $tournamentManager->createTournament($data);
            $success = "Tournament created successfully!";
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }
    
    if (isset($_POST['generate_bracket'])) {
        try {
            $bracket = $tournamentManager->generateBracket($_POST['tournament_id']);
            $success = "Tournament bracket generated successfully!";
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }
}

$tournaments = $tournamentManager->getAllTournaments();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tournament Management - Admin Panel</title>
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
                <a href="<?php echo BASE_URL; ?>/public/admin/">Admin Panel</a> > Tournaments
            </div>

            <div class="hero">
                <h2>🏆 Tournament Management</h2>
                <p>Create and manage tournaments with single/double elimination brackets.</p>
            </div>

            <?php if (isset($success)): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <!-- Create Tournament Form -->
            <div class="card">
                <h3>Create New Tournament</h3>
                <form method="POST" class="form">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="name">Tournament Name</label>
                            <input type="text" id="name" name="name" required>
                        </div>
                        <div class="form-group">
                            <label for="type">Tournament Type</label>
                            <select id="type" name="type" required>
                                <option value="single_elimination">Single Elimination</option>
                                <option value="double_elimination">Double Elimination</option>
                                <option value="round_robin">Round Robin</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="start_date">Start Date</label>
                            <input type="date" id="start_date" name="start_date" required>
                        </div>
                        <div class="form-group">
                            <label for="end_date">End Date (Optional)</label>
                            <input type="date" id="end_date" name="end_date">
                        </div>
                        <div class="form-group">
                            <label for="max_teams">Max Teams</label>
                            <input type="number" id="max_teams" name="max_teams" value="16" min="2" max="64" required>
                        </div>
                    </div>
                    
                    <button type="submit" name="create_tournament" class="btn btn-primary">Create Tournament</button>
                </form>
            </div>

            <!-- Tournaments List -->
            <div class="card">
                <h3>Existing Tournaments</h3>
                <?php if (empty($tournaments)): ?>
                    <div class="alert alert-info">
                        <p>No tournaments created yet.</p>
                    </div>
                <?php else: ?>
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Type</th>
                                    <th>Status</th>
                                    <th>Start Date</th>
                                    <th>Max Teams</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($tournaments as $tournament): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($tournament['name']); ?></td>
                                        <td><?php echo ucwords(str_replace('_', ' ', $tournament['type'])); ?></td>
                                        <td>
                                            <span class="status status-<?php echo $tournament['status']; ?>">
                                                <?php echo ucfirst($tournament['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('M d, Y', strtotime($tournament['start_date'])); ?></td>
                                        <td><?php echo $tournament['max_teams']; ?></td>
                                        <td>
                                            <a href="<?php echo BASE_URL; ?>/public/admin/tournament_bracket.php?id=<?php echo $tournament['id']; ?>" 
                                               class="btn btn-sm btn-primary">Manage Bracket</a>
                                            <a href="<?php echo BASE_URL; ?>/public/tournament_bracket.php?id=<?php echo $tournament['id']; ?>" 
                                               class="btn btn-sm btn-secondary">View</a>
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
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .status {
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .status-upcoming {
            background: #fff3cd;
            color: #856404;
        }

        .status-active {
            background: #d4edda;
            color: #155724;
        }

        .status-completed {
            background: #d1ecf1;
            color: #0c5460;
        }
    </style>
</body>
</html>
