<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../lib/Auth.php';
require_once __DIR__ . '/../../lib/ScheduleGenerator.php';
require_once __DIR__ . '/../../lib/TeamManager.php';

Auth::startSession();
Auth::checkSessionTimeout();
Auth::requireAdmin();

$user = Auth::getCurrentUser();
$scheduleGenerator = new ScheduleGenerator();
$teamManager = new TeamManager();

$errors = [];
$success = '';
$preview = null;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['generate_preview'])) {
        $startDate = $_POST['start_date'] ?? '';
        $endDate = $_POST['end_date'] ?? '';
        $location = trim($_POST['location'] ?? '');
        
        // Set constraints
        $constraints = [
            'max_games_per_day' => (int)($_POST['max_games_per_day'] ?? 4),
            'games_per_week' => (int)($_POST['games_per_week'] ?? 3),
            'start_time' => $_POST['start_time'] ?? '18:00',
            'end_time' => $_POST['end_time'] ?? '22:00',
            'game_duration' => (int)($_POST['game_duration'] ?? 90),
            'available_days' => $_POST['available_days'] ?? [1, 2, 3, 4, 5, 6, 0]
        ];
        
        $scheduleGenerator->setConstraints($constraints);
        
        if (empty($startDate) || empty($endDate)) {
            $errors[] = 'Start date and end date are required.';
        } elseif (strtotime($startDate) >= strtotime($endDate)) {
            $errors[] = 'End date must be after start date.';
        } else {
            $preview = $scheduleGenerator->generatePreview($startDate, $endDate, $location);
        }
    }
    
    if (isset($_POST['generate_schedule']) && $preview) {
        $startDate = $_POST['start_date'] ?? '';
        $endDate = $_POST['end_date'] ?? '';
        $location = trim($_POST['location'] ?? '');
        $clearExisting = isset($_POST['clear_existing']);
        
        if ($clearExisting) {
            $cleared = $scheduleGenerator->clearExistingSchedule();
            $success .= "Cleared $cleared existing games. ";
        }
        
        try {
            $result = $scheduleGenerator->generateSchedule($startDate, $endDate, $location);
            $success .= "Successfully generated {$result['total_games']} games!";
            $preview = null; // Clear preview after generation
        } catch (Exception $e) {
            $errors[] = 'Failed to generate schedule: ' . $e->getMessage();
        }
    }
}

// Get current schedule statistics
$stats = $scheduleGenerator->getScheduleStatistics();
$teams = $teamManager->getApprovedTeams();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Schedule Generator - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/public/css/style.css">
    <style>
        .constraints-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
        }
        .day-checkboxes {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 0.5rem;
        }
        .day-checkbox {
            text-align: center;
        }
        .preview-container {
            max-height: 400px;
            overflow-y: auto;
            border: 1px solid #e9ecef;
            border-radius: 5px;
            padding: 1rem;
        }
        .game-item {
            padding: 0.5rem;
            border-bottom: 1px solid #f8f9fa;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .game-item:last-child {
            border-bottom: none;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        .stat-card {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 5px;
            text-align: center;
        }
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #1e3c72;
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="container">
            <h1 class="logo">Schedule Generator</h1>
            <nav class="nav">
                <a href="<?php echo BASE_URL; ?>/public/admin/index.php" class="nav-link">← Back to Admin</a>
                <span class="user-info">Welcome, <?php echo htmlspecialchars($user['full_name']); ?></span>
                <a href="<?php echo BASE_URL; ?>/public/logout.php" class="nav-link">Logout</a>
            </nav>
        </div>
    </header>

    <main class="main">
        <div class="container">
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

            <!-- Current Schedule Statistics -->
            <div class="form-container">
                <h2>Current Schedule Statistics</h2>
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['total_games']; ?></div>
                        <div>Total Games</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['game_days']; ?></div>
                        <div>Game Days</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo count($teams); ?></div>
                        <div>Approved Teams</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo count($teams) * (count($teams) - 1) / 2; ?></div>
                        <div>Possible Matchups</div>
                    </div>
                </div>
                
                <?php if ($stats['first_game']): ?>
                    <p><strong>First Game:</strong> <?php echo date('M d, Y g:i A', strtotime($stats['first_game'])); ?></p>
                    <p><strong>Last Game:</strong> <?php echo date('M d, Y g:i A', strtotime($stats['last_game'])); ?></p>
                <?php endif; ?>
            </div>

            <!-- Schedule Generator Form -->
            <div class="form-container">
                <h2>Generate New Schedule</h2>
                
                <?php if (count($teams) < 2): ?>
                    <div class="alert alert-danger">
                        <strong>Cannot generate schedule:</strong> At least 2 approved teams are required.
                        <br><a href="<?php echo BASE_URL; ?>/public/admin/index.php">Go to team management</a>
                    </div>
                <?php else: ?>
                    <form method="POST">
                        <h3>Tournament Period</h3>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="start_date">Start Date</label>
                                <input type="date" id="start_date" name="start_date" class="form-control" 
                                       value="<?php echo htmlspecialchars($_POST['start_date'] ?? date('Y-m-d', strtotime('+1 week'))); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="end_date">End Date</label>
                                <input type="date" id="end_date" name="end_date" class="form-control" 
                                       value="<?php echo htmlspecialchars($_POST['end_date'] ?? date('Y-m-d', strtotime('+1 month'))); ?>" required>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="location">Default Location (Optional)</label>
                            <input type="text" id="location" name="location" class="form-control" 
                                   value="<?php echo htmlspecialchars($_POST['location'] ?? ''); ?>" 
                                   placeholder="Main gym or venue">
                        </div>

                        <h3>Schedule Constraints</h3>
                        <div class="constraints-grid">
                            <div class="form-group">
                                <label for="max_games_per_day">Max Games Per Day</label>
                                <input type="number" id="max_games_per_day" name="max_games_per_day" 
                                       class="form-control" value="<?php echo htmlspecialchars($_POST['max_games_per_day'] ?? '4'); ?>" 
                                       min="1" max="10" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="start_time">Start Time</label>
                                <input type="time" id="start_time" name="start_time" class="form-control" 
                                       value="<?php echo htmlspecialchars($_POST['start_time'] ?? '18:00'); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="end_time">End Time</label>
                                <input type="time" id="end_time" name="end_time" class="form-control" 
                                       value="<?php echo htmlspecialchars($_POST['end_time'] ?? '22:00'); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="game_duration">Game Duration (minutes)</label>
                                <input type="number" id="game_duration" name="game_duration" class="form-control" 
                                       value="<?php echo htmlspecialchars($_POST['game_duration'] ?? '90'); ?>" 
                                       min="60" max="180" required>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Available Days</label>
                            <div class="day-checkboxes">
                                <?php 
                                $days = [
                                    1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday',
                                    5 => 'Friday', 6 => 'Saturday', 0 => 'Sunday'
                                ];
                                $selectedDays = $_POST['available_days'] ?? [1, 2, 3, 4, 5, 6, 0];
                                foreach ($days as $value => $label): 
                                ?>
                                <div class="day-checkbox">
                                    <label>
                                        <input type="checkbox" name="available_days[]" value="<?php echo $value; ?>" 
                                               <?php echo in_array($value, $selectedDays) ? 'checked' : ''; ?>>
                                        <?php echo $label; ?>
                                    </label>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <button type="submit" name="generate_preview" class="btn btn-primary">Generate Preview</button>
                    </form>
                <?php endif; ?>
            </div>

            <!-- Schedule Preview -->
            <?php if ($preview): ?>
                <div class="form-container">
                    <h2>Schedule Preview</h2>
                    
                    <div class="alert alert-info">
                        <strong>Preview Results:</strong><br>
                        • <?php echo $preview['total_teams']; ?> teams<br>
                        • <?php echo $preview['total_matchups']; ?> total matchups<br>
                        • <?php echo $preview['available_slots']; ?> available time slots<br>
                        • <?php echo $preview['scheduled_games']; ?> games can be scheduled
                    </div>
                    
                    <?php if ($preview['scheduled_games'] > 0): ?>
                        <div class="preview-container">
                            <h3>Generated Games</h3>
                            <?php foreach ($preview['schedule'] as $game): ?>
                                <div class="game-item">
                                    <div>
                                        <strong><?php echo htmlspecialchars($game['home_team_name']); ?></strong> vs 
                                        <strong><?php echo htmlspecialchars($game['away_team_name']); ?></strong>
                                    </div>
                                    <div>
                                        <?php echo date('M d, Y g:i A', strtotime($game['game_datetime'])); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <form method="POST" style="margin-top: 1rem;">
                            <input type="hidden" name="start_date" value="<?php echo htmlspecialchars($_POST['start_date']); ?>">
                            <input type="hidden" name="end_date" value="<?php echo htmlspecialchars($_POST['end_date']); ?>">
                            <input type="hidden" name="location" value="<?php echo htmlspecialchars($_POST['location']); ?>">
                            <input type="hidden" name="max_games_per_day" value="<?php echo htmlspecialchars($_POST['max_games_per_day']); ?>">
                            <input type="hidden" name="start_time" value="<?php echo htmlspecialchars($_POST['start_time']); ?>">
                            <input type="hidden" name="end_time" value="<?php echo htmlspecialchars($_POST['end_time']); ?>">
                            <input type="hidden" name="game_duration" value="<?php echo htmlspecialchars($_POST['game_duration']); ?>">
                            <?php foreach ($_POST['available_days'] as $day): ?>
                                <input type="hidden" name="available_days[]" value="<?php echo $day; ?>">
                            <?php endforeach; ?>
                            
                            <div class="form-group">
                                <label>
                                    <input type="checkbox" name="clear_existing" value="1" checked>
                                    Clear existing games before generating new schedule
                                </label>
                            </div>
                            
                            <button type="submit" name="generate_schedule" class="btn btn-primary">Generate Full Schedule</button>
                            <a href="?" class="btn btn-secondary">Cancel</a>
                        </form>
                    <?php else: ?>
                        <div class="alert alert-warning">
                            <strong>No games can be scheduled</strong> with the current constraints. 
                            Try adjusting the date range, available days, or time slots.
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>
