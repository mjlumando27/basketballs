<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../lib/Auth.php';
require_once __DIR__ . '/../lib/TeamManager.php';
require_once __DIR__ . '/../lib/SettingsManager.php';

Auth::startSession();
Auth::checkSessionTimeout();
Auth::requirePlayer();

$user = Auth::getCurrentUser();
$teamManager = new TeamManager();
$settingsManager = new SettingsManager();

$errors = [];
$success = false;

// Check if user already has a team
$existingTeam = $teamManager->getTeamByUserId($user['id']);
if ($existingTeam) {
    header('Location: ' . BASE_URL . '/public/manage_team.php');
    exit;
}

// Check if registration is still open
if (!$settingsManager->canApproveTeam()) {
    $errors[] = 'Registration is currently closed. Maximum number of teams reached.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($errors)) {
    $teamData = [
        'name' => trim($_POST['team_name'] ?? ''),
        'coach_name' => trim($_POST['coach_name'] ?? ''),
        'logo_path' => null,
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
    
    for ($i = 0; $i < count($playerNames); $i++) {
        $name = trim($playerNames[$i]);
        $jersey = $jerseyNumbers[$i] ?? '';
        
        if (!empty($name)) {
            $teamData['players'][] = [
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
            $teamId = $teamManager->createTeam($teamData, $user['id']);
            $success = true;
        } catch (Exception $e) {
            $errors[] = 'Failed to register team. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Team - <?php echo APP_NAME; ?></title>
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
                <td><button type="button" class="btn btn-danger" onclick="removePlayerRow(this)">Remove</button></td>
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
                <a href="<?php echo BASE_URL; ?>/public/manage_team.php" class="nav-link">My Team</a>
                <span class="user-info">Welcome, <?php echo htmlspecialchars($user['full_name']); ?></span>
                <a href="<?php echo BASE_URL; ?>/public/logout.php" class="nav-link">Logout</a>
            </nav>
        </div>
    </header>

    <main class="main">
        <div class="container">
            <div class="form-container">
                <h2>Register Your Team</h2>
                <div class="alert alert-info">
                    <h3>📋 Registration Checklist</h3>
                    <ul style="margin: 0.5rem 0; padding-left: 1.5rem;">
                        <li>Team name and coach information</li>
                        <li>At least 1 player (maximum 12)</li>
                        <li>Optional team logo upload</li>
                        <li>All information will be reviewed by admin</li>
                    </ul>
                </div>
                
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <strong>Success!</strong> Your team has been registered and is pending approval.
                        <br><br>
                        <a href="<?php echo BASE_URL; ?>/public/manage_team.php" class="btn btn-primary">Manage Team</a>
                    </div>
                <?php else: ?>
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
                                   value="<?php echo htmlspecialchars($_POST['team_name'] ?? ''); ?>" 
                                   placeholder="e.g., Thunder Hawks" required>
                            <small style="color: #666;">Choose a unique and memorable team name</small>
                        </div>

                        <div class="form-group">
                            <label for="coach_name">Coach Name *</label>
                            <input type="text" id="coach_name" name="coach_name" class="form-control" 
                                   value="<?php echo htmlspecialchars($_POST['coach_name'] ?? ''); ?>" 
                                   placeholder="e.g., John Smith" required>
                            <small style="color: #666;">Primary contact person for the team</small>
                        </div>

                        <div class="form-group">
                            <label for="team_logo">Team Logo (Optional)</label>
                            <input type="file" id="team_logo" name="team_logo" class="form-control" 
                                   accept="image/jpeg,image/png,image/gif">
                            <small style="color: #666;">JPG, PNG, or GIF files only. Max 2MB. Will appear on league poster.</small>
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
                                    <tr>
                                        <td><input type="text" name="player_name[]" class="form-control" placeholder="Full name" required></td>
                                        <td><input type="number" name="jersey_number[]" class="form-control" placeholder="#" min="0" max="99"></td>
                                        <td></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="mb-3">
                            <button type="button" class="btn btn-secondary" onclick="addPlayerRow()">Add Player</button>
                        </div>

                        <button type="submit" class="btn btn-primary" style="width: 100%;">Register Team</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </main>
</body>
</html>