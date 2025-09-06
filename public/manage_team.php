<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../lib/Auth.php';
require_once __DIR__ . '/../lib/TeamManager.php';
require_once __DIR__ . '/../lib/GameManager.php';

Auth::startSession();
Auth::checkSessionTimeout();
Auth::requirePlayer();

$user = Auth::getCurrentUser();
$teamManager = new TeamManager();
$gameManager = new GameManager();

$team = $teamManager->getTeamByUserId($user['id']);
$errors = [];
$success = false;

if (!$team) {
    header('Location: ' . BASE_URL . '/public/register.php');
    exit;
}

$players = $teamManager->getTeamPlayers($team['id']);
$games = $teamManager->getTeamGames($team['id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_team'])) {
    $teamData = [
        'name' => trim($_POST['team_name'] ?? ''),
        'coach_name' => trim($_POST['coach_name'] ?? ''),
        'logo_path' => $team['logo_path'],
        'players' => []
    ];

    // Validate team data
    if (empty($teamData['name'])) {
        $errors[] = 'Team name is required.';
    }
    if (empty($teamData['coach_name'])) {
        $errors[] = 'Coach name is required.';
    }

    // Process logo upload
    if (isset($_FILES['team_logo']) && $_FILES['team_logo']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = UPLOAD_DIR;
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        
        $fileInfo = pathinfo($_FILES['team_logo']['name']);
        $extension = strtolower($fileInfo['extension'] ?? '');
        
        if (in_array($extension, ['jpg', 'jpeg', 'png', 'gif'])) {
            $filename = 'logo_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $extension;
            $filepath = $uploadDir . DIRECTORY_SEPARATOR . $filename;
            
            if (move_uploaded_file($_FILES['team_logo']['tmp_name'], $filepath)) {
                $teamData['logo_path'] = $filename;
            }
        } else {
            $errors[] = 'Invalid file type. Please upload JPG, PNG, or GIF images only.';
        }
    }

    // Process players
    $playerNames = $_POST['player_name'] ?? [];
    $jerseyNumbers = $_POST['jersey_number'] ?? [];
    $playerIds = $_POST['player_id'] ?? [];
    
    for ($i = 0; $i < count($playerNames); $i++) {
        $name = trim($playerNames[$i]);
        $jersey = $jerseyNumbers[$i] ?? '';
        $playerId = $playerIds[$i] ?? '';
        
        if (!empty($name)) {
            $teamData['players'][] = [
                'id' => !empty($playerId) ? (int)$playerId : null,
                'name' => $name,
                'jersey' => !empty($jersey) ? (int)$jersey : null
            ];
        }
    }

    if (count($teamData['players']) === 0) {
        $errors[] = 'At least one player is required.';
    }
    if (count($teamData['players']) > 12) {
        $errors[] = 'Maximum 12 players allowed.';
    }

    if (empty($errors)) {
        try {
            if ($teamManager->updateTeam($team['id'], $teamData, $user['id'])) {
                $success = true;
                // Refresh team data
                $team = $teamManager->getTeamByUserId($user['id']);
                $players = $teamManager->getTeamPlayers($team['id']);
            } else {
                $errors[] = 'Failed to update team. You may not have permission.';
            }
        } catch (Exception $e) {
            $errors[] = 'Failed to update team. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Team - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/public/css/style.css">
    <script>
        function addPlayerRow() {
            const tbody = document.getElementById('players-body');
            if (tbody.children.length >= 12) {
                alert('Maximum 12 players allowed.');
                return;
            }
            
            const row = document.createElement('tr');
            row.innerHTML = `
                <td><input type="text" name="player_name[]" class="form-control" placeholder="Full name" required></td>
                <td><input type="number" name="jersey_number[]" class="form-control" placeholder="#" min="0" max="99"></td>
                <td><input type="hidden" name="player_id[]" value=""><button type="button" class="btn btn-danger" onclick="removePlayerRow(this)">Remove</button></td>
            `;
            tbody.appendChild(row);
        }
        
        function removePlayerRow(button) {
            const tbody = document.getElementById('players-body');
            if (tbody.children.length > 1) {
                button.closest('tr').remove();
            }
        }
    </script>
</head>
<body>
    <header class="header">
        <div class="container">
            <h1 class="logo"><?php echo APP_NAME; ?></h1>
            <nav class="nav">
                <a href="<?php echo BASE_URL; ?>/public/index.php" class="nav-link">Home</a>
                <a href="<?php echo BASE_URL; ?>/public/register.php" class="nav-link">Register Team</a>
                <span class="user-info">Welcome, <?php echo htmlspecialchars($user['full_name']); ?></span>
                <a href="<?php echo BASE_URL; ?>/public/logout.php" class="nav-link">Logout</a>
            </nav>
        </div>
    </header>

    <main class="main">
        <div class="container">
            <div class="form-container">
                <h2>Manage Your Team</h2>
                
                <div class="status-cards">
                    <div class="status-card status-<?php echo $team['status']; ?>">
                        <h3>Team Status</h3>
                        <div class="status-indicator">
                            <?php if ($team['status'] === 'approved'): ?>
                                <span class="status-icon">✅</span>
                                <span class="status-text">Approved & Ready to Play!</span>
                            <?php elseif ($team['status'] === 'pending'): ?>
                                <span class="status-icon">⏳</span>
                                <span class="status-text">Pending Admin Approval</span>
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
                        <h3>Team Details</h3>
                        <p><strong>Access Code:</strong> <code><?php echo htmlspecialchars($team['access_code']); ?></code></p>
                        <p><strong>Players:</strong> <?php echo count($players); ?>/12</p>
                        <p><strong>Created:</strong> <?php echo date('M d, Y', strtotime($team['created_at'])); ?></p>
                    </div>
                </div>

                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <strong>Success!</strong> Your team has been updated.
                    </div>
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

                <form method="POST" enctype="multipart/form-data">
                    <h3>Team Information</h3>
                    
                    <div class="form-group">
                        <label for="team_name">Team Name *</label>
                        <input type="text" id="team_name" name="team_name" class="form-control" 
                               value="<?php echo htmlspecialchars($team['name']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="coach_name">Coach Name *</label>
                        <input type="text" id="coach_name" name="coach_name" class="form-control" 
                               value="<?php echo htmlspecialchars($team['coach_name']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="team_logo">Team Logo</label>
                        <input type="file" id="team_logo" name="team_logo" class="form-control" 
                               accept="image/jpeg,image/png,image/gif">
                        <?php if (!empty($team['logo_path'])): ?>
                            <div class="mt-2">
                                <img src="<?php echo UPLOAD_URL . '/' . htmlspecialchars($team['logo_path']); ?>" 
                                     alt="Current logo" style="max-height: 100px; border-radius: 5px;">
                                <br><small style="color: #666;">Current logo</small>
                            </div>
                        <?php endif; ?>
                        <small style="color: #666;">JPG, PNG, or GIF files only. Max 2MB.</small>
                    </div>

                    <h3>Players (Maximum 12)</h3>
                    
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Player Name *</th>
                                    <th>Jersey Number</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody id="players-body">
                                <?php foreach ($players as $player): ?>
                                <tr>
                                    <td>
                                        <input type="text" name="player_name[]" class="form-control" 
                                               value="<?php echo htmlspecialchars($player['full_name']); ?>" required>
                                    </td>
                                    <td>
                                        <input type="number" name="jersey_number[]" class="form-control" 
                                               value="<?php echo htmlspecialchars($player['jersey_number'] ?? ''); ?>" 
                                               min="0" max="99">
                                    </td>
                                    <td>
                                        <input type="hidden" name="player_id[]" value="<?php echo $player['id']; ?>">
                                        <button type="button" class="btn btn-danger" onclick="removePlayerRow(this)">Remove</button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="mb-3">
                        <button type="button" class="btn btn-secondary" onclick="addPlayerRow()">Add Player</button>
                    </div>

                    <button type="submit" name="update_team" class="btn btn-primary" style="width: 100%;">Update Team</button>
                </form>

                <?php if (!empty($games)): ?>
                    <h3>Upcoming Games</h3>
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Date & Time</th>
                                    <th>Opponent</th>
                                    <th>Home/Away</th>
                                    <th>Location</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($games as $game): ?>
                                <tr>
                                    <td><?php echo date('M d, Y g:i A', strtotime($game['game_datetime'])); ?></td>
                                    <td><?php echo htmlspecialchars($game['home_team_id'] == $team['id'] ? $game['away_name'] : $game['home_name']); ?></td>
                                    <td><?php echo $game['home_team_id'] == $team['id'] ? 'Home' : 'Away'; ?></td>
                                    <td><?php echo htmlspecialchars($game['location'] ?? ''); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</body>
</html>