<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../lib/Auth.php';
require_once __DIR__ . '/../../lib/TeamManager.php';
require_once __DIR__ . '/../../lib/GameManager.php';
require_once __DIR__ . '/../../lib/SettingsManager.php';

Auth::startSession();
Auth::checkSessionTimeout();
Auth::requireAdmin();

$user = Auth::getCurrentUser();
$teamManager = new TeamManager();
$gameManager = new GameManager();
$settingsManager = new SettingsManager();

$errors = [];
$success = false;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_settings'])) {
        // Update settings
        $maxSlots = (int)($_POST['max_team_slots'] ?? 8);
        $leagueTitle = trim($_POST['league_title'] ?? '');
        
        $settingsManager->setMaxTeamSlots($maxSlots);
        $settingsManager->setLeagueTitle($leagueTitle);
        
        // Handle league logo upload
        if (isset($_FILES['league_logo']) && $_FILES['league_logo']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = UPLOAD_DIR;
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            $fileInfo = pathinfo($_FILES['league_logo']['name']);
            $extension = strtolower($fileInfo['extension'] ?? '');
            
            if (in_array($extension, ['jpg', 'jpeg', 'png', 'gif'])) {
                $filename = 'league_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $extension;
                $filepath = $uploadDir . DIRECTORY_SEPARATOR . $filename;
                
                if (move_uploaded_file($_FILES['league_logo']['tmp_name'], $filepath)) {
                    $settingsManager->setLeagueLogo($filename);
                }
            }
        }
        
        $success = 'Settings updated successfully.';
    }
    
    if (isset($_POST['team_decision'])) {
        // Approve/reject team
        $teamId = (int)($_POST['team_id'] ?? 0);
        $decision = $_POST['team_decision'];
        $remarks = trim($_POST['remarks'] ?? '');
        
        if ($decision === 'approve' && !$settingsManager->canApproveTeam()) {
            $errors[] = 'Cannot approve: maximum team slots reached.';
        } else {
            $status = $decision === 'approve' ? 'approved' : 'rejected';
            if ($teamManager->updateTeamStatus($teamId, $status, $remarks)) {
                $success = 'Team ' . $status . ' successfully.';
            } else {
                $errors[] = 'Failed to update team status.';
            }
        }
    }
    
    if (isset($_POST['create_game'])) {
        // Create new game
        $gameData = [
            'home_team_id' => (int)($_POST['home_team_id'] ?? 0),
            'away_team_id' => (int)($_POST['away_team_id'] ?? 0),
            'game_datetime' => $_POST['game_datetime'] ?? '',
            'location' => trim($_POST['location'] ?? '')
        ];
        
        $gameErrors = $gameManager->validateGameData($gameData);
        if (empty($gameErrors)) {
            try {
                $gameManager->createGame($gameData);
                $success = 'Game created successfully.';
            } catch (Exception $e) {
                $errors[] = 'Failed to create game.';
            }
        } else {
            $errors = array_merge($errors, $gameErrors);
        }
    }
}

// Get data for display
$teams = $teamManager->getAllTeams();
$approvedTeams = $teamManager->getApprovedTeams();
$games = $gameManager->getAllGames();
$maxSlots = $settingsManager->getMaxTeamSlots();
$leagueTitle = $settingsManager->getLeagueTitle();
$leagueLogo = $settingsManager->getLeagueLogo();
$approvedCount = $settingsManager->getApprovedTeamCount();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/public/css/style.css">
</head>
<body>
    <header class="header">
        <div class="container">
            <h1 class="logo">Admin Panel</h1>
            <nav class="nav">
                <a href="<?php echo BASE_URL; ?>/public/index.php" class="nav-link">Back to Site</a>
                <a href="<?php echo BASE_URL; ?>/public/admin/tournaments.php" class="nav-link">Tournaments</a>
                <a href="<?php echo BASE_URL; ?>/public/admin/teams.php" class="nav-link">Teams</a>
                <a href="<?php echo BASE_URL; ?>/public/admin/games.php" class="nav-link">Games</a>
                <a href="<?php echo BASE_URL; ?>/public/admin/schedule_generator.php" class="nav-link">Schedule Generator</a>
                <a href="<?php echo BASE_URL; ?>/public/admin/payments.php" class="nav-link">Payments</a>
                <a href="<?php echo BASE_URL; ?>/public/admin/reports.php" class="nav-link">Reports</a>
                <span class="user-info">Welcome, <?php echo htmlspecialchars($user['full_name']); ?></span>
                <a href="<?php echo BASE_URL; ?>/public/logout.php" class="nav-link">Logout</a>
            </nav>
        </div>
    </header>

    <main class="main">
        <div class="container">
            <!-- Breadcrumb -->
            <nav class="breadcrumb">
                <a href="<?php echo BASE_URL; ?>/public/index.php">Home</a> > 
                <a href="<?php echo BASE_URL; ?>/public/admin/index.php">Admin Panel</a>
            </nav>

            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul style="margin: 0; padding-left: 1.5rem;">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <!-- Settings Section -->
            <div class="form-container">
                <h2>League Settings</h2>
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="max_team_slots">Maximum Team Slots</label>
                            <input type="number" id="max_team_slots" name="max_team_slots" 
                                   class="form-control" value="<?php echo $maxSlots; ?>" min="1" required>
                        </div>
                        <div class="form-group">
                            <label for="league_title">League Title</label>
                            <input type="text" id="league_title" name="league_title" 
                                   class="form-control" value="<?php echo htmlspecialchars($leagueTitle); ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="league_logo">League Logo (Optional)</label>
                        <input type="file" id="league_logo" name="league_logo" 
                               class="form-control" accept="image/jpeg,image/png,image/gif">
                        <?php if (!empty($leagueLogo)): ?>
                            <div class="mt-2">
                                <img src="<?php echo UPLOAD_URL . '/' . htmlspecialchars($leagueLogo); ?>" 
                                     alt="League logo" style="max-height: 60px; border-radius: 5px;">
                                <br><small style="color: #666;">Current logo</small>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <button type="submit" name="update_settings" class="btn btn-primary">Update Settings</button>
                </form>
            </div>

            <!-- Team Management Section -->
            <div class="form-container">
                <h2>Team Management</h2>
                <p><strong>Approved Teams:</strong> <?php echo $approvedCount; ?> / <?php echo $maxSlots; ?></p>
                
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Team Name</th>
                                <th>Coach</th>
                                <th>Status</th>
                                <th>Players</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($teams as $team): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($team['name']); ?></td>
                                <td><?php echo htmlspecialchars($team['coach_name']); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $team['status'] === 'approved' ? 'success' : ($team['status'] === 'rejected' ? 'danger' : 'warning'); ?>">
                                        <?php echo ucfirst($team['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo count($teamManager->getTeamPlayers($team['id'])); ?></td>
                                <td><?php echo date('M d, Y', strtotime($team['created_at'])); ?></td>
                                <td>
                                    <?php if ($team['status'] === 'pending'): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="team_id" value="<?php echo $team['id']; ?>">
                                            <input type="text" name="remarks" placeholder="Remarks (optional)" 
                                                   style="width: 150px; padding: 4px; margin-right: 5px;">
                                            <button type="submit" name="team_decision" value="approve" 
                                                    class="btn btn-primary" style="padding: 4px 8px; font-size: 12px;">
                                                Approve
                                            </button>
                                            <button type="submit" name="team_decision" value="reject" 
                                                    class="btn btn-danger" style="padding: 4px 8px; font-size: 12px;">
                                                Reject
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <small style="color: #666;">
                                            <?php if (!empty($team['remarks'])): ?>
                                                <?php echo htmlspecialchars($team['remarks']); ?>
                                            <?php else: ?>
                                                No remarks
                                            <?php endif; ?>
                                        </small>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Schedule Generator Section -->
            <div class="form-container">
                <h2>Automatic Schedule Generator</h2>
                <p>Generate fair, balanced schedules for all approved teams automatically.</p>
                <a href="<?php echo BASE_URL; ?>/public/admin/schedule_generator.php" class="btn btn-primary">Open Schedule Generator</a>
            </div>

            <!-- Game Management Section -->
            <div class="form-container">
                <h2>Manual Game Management</h2>
                
                <h3>Create New Game</h3>
                <form method="POST">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="home_team_id">Home Team</label>
                            <select id="home_team_id" name="home_team_id" class="form-control" required>
                                <option value="">Select home team</option>
                                <?php foreach ($approvedTeams as $team): ?>
                                    <option value="<?php echo $team['id']; ?>"><?php echo htmlspecialchars($team['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="away_team_id">Away Team</label>
                            <select id="away_team_id" name="away_team_id" class="form-control" required>
                                <option value="">Select away team</option>
                                <?php foreach ($approvedTeams as $team): ?>
                                    <option value="<?php echo $team['id']; ?>"><?php echo htmlspecialchars($team['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="game_datetime">Date & Time</label>
                            <input type="datetime-local" id="game_datetime" name="game_datetime" 
                                   class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label for="location">Location (Optional)</label>
                            <input type="text" id="location" name="location" 
                                   class="form-control" placeholder="Gym name or address">
                        </div>
                    </div>
                    
                    <button type="submit" name="create_game" class="btn btn-primary">Create Game</button>
                </form>

                <h3>All Games</h3>
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date & Time</th>
                                <th>Home Team</th>
                                <th>Away Team</th>
                                <th>Location</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($games as $game): ?>
                            <tr>
                                <td><?php echo date('M d, Y g:i A', strtotime($game['game_datetime'])); ?></td>
                                <td><?php echo htmlspecialchars($game['home_name']); ?></td>
                                <td><?php echo htmlspecialchars($game['away_name']); ?></td>
                                <td><?php echo htmlspecialchars($game['location'] ?? ''); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <style>
        .badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
        }
        .badge-success { background: #d4edda; color: #155724; }
        .badge-danger { background: #f8d7da; color: #721c24; }
        .badge-warning { background: #fff3cd; color: #856404; }
    </style>
</body>
</html>