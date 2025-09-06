<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../lib/Auth.php';
require_once __DIR__ . '/../lib/NotificationManager.php';

Auth::startSession();
Auth::checkSessionTimeout();
Auth::requireLogin();

$user = Auth::getCurrentUser();
$notificationManager = new NotificationManager();

$notifications = $notificationManager->getUserNotifications($user['id']);
$unreadCount = $notificationManager->getUnreadCount($user['id']);

// Handle mark as read
if (isset($_GET['mark_read'])) {
    $notificationManager->markAsRead($_GET['mark_read'], $user['id']);
    header('Location: ' . BASE_URL . '/public/notifications.php');
    exit;
}

// Handle mark all as read
if (isset($_POST['mark_all_read'])) {
    $notificationManager->markAllAsRead($user['id']);
    header('Location: ' . BASE_URL . '/public/notifications.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/public/css/style.css">
</head>
<body>
    <header class="header">
        <div class="container">
            <h1 class="logo"><?php echo APP_NAME; ?></h1>
            <nav class="nav">
                <a href="<?php echo BASE_URL; ?>/public/index.php" class="nav-link">Home</a>
                <a href="<?php echo BASE_URL; ?>/public/notifications.php" class="nav-link">
                    Notifications
                    <?php if ($unreadCount > 0): ?>
                        <span class="notification-badge"><?php echo $unreadCount; ?></span>
                    <?php endif; ?>
                </a>
                <a href="<?php echo BASE_URL; ?>/public/schedule.php" class="nav-link">Schedule</a>
                <a href="<?php echo BASE_URL; ?>/public/standings.php" class="nav-link">Standings</a>
                
                <?php if (Auth::isPlayer()): ?>
                    <a href="<?php echo BASE_URL; ?>/public/register.php" class="nav-link">Register Team</a>
                    <a href="<?php echo BASE_URL; ?>/public/manage_team.php" class="nav-link">My Team</a>
                <?php endif; ?>
                
                <?php if (Auth::isAdmin()): ?>
                    <a href="<?php echo BASE_URL; ?>/public/admin/" class="nav-link">Admin Panel</a>
                <?php endif; ?>
                
                <span class="user-info">Welcome, <?php echo htmlspecialchars($user['full_name']); ?></span>
                <a href="<?php echo BASE_URL; ?>/public/logout.php" class="nav-link">Logout</a>
            </nav>
        </div>
    </header>

    <main class="main">
        <div class="container">
            <div class="hero">
                <h2>🔔 Notifications</h2>
                <p>Stay updated with the latest league news and updates.</p>
            </div>

            <?php if ($unreadCount > 0): ?>
                <div class="notification-actions">
                    <form method="POST" style="display: inline;">
                        <button type="submit" name="mark_all_read" class="btn btn-secondary">
                            Mark All as Read
                        </button>
                    </form>
                </div>
            <?php endif; ?>

            <div class="notifications-container">
                <?php if (empty($notifications)): ?>
                    <div class="alert alert-info">
                        <h3>No Notifications</h3>
                        <p>You're all caught up! New notifications will appear here.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($notifications as $notification): ?>
                        <div class="notification-item <?php echo $notification['is_read'] ? 'read' : 'unread'; ?>">
                            <div class="notification-icon">
                                <?php
                                $icons = [
                                    'game_update' => '🏀',
                                    'team_announcement' => '📢',
                                    'admin_broadcast' => '📢',
                                    'payment_reminder' => '💳',
                                    'tournament_update' => '🏆'
                                ];
                                echo $icons[$notification['type']] ?? '📢';
                                ?>
                            </div>
                            
                            <div class="notification-content">
                                <div class="notification-header">
                                    <h4><?php echo htmlspecialchars($notification['title']); ?></h4>
                                    <span class="notification-time">
                                        <?php echo date('M d, Y g:i A', strtotime($notification['created_at'])); ?>
                                    </span>
                                </div>
                                
                                <p class="notification-message">
                                    <?php echo nl2br(htmlspecialchars($notification['message'])); ?>
                                </p>
                                
                                <?php if ($notification['team_name']): ?>
                                    <p class="notification-team">
                                        <strong>Team:</strong> <?php echo htmlspecialchars($notification['team_name']); ?>
                                    </p>
                                <?php endif; ?>
                                
                                <?php if (!$notification['is_read']): ?>
                                    <div class="notification-actions">
                                        <a href="?mark_read=<?php echo $notification['id']; ?>" 
                                           class="btn btn-sm btn-primary">Mark as Read</a>
                                    </div>
                                <?php endif; ?>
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
        .notification-badge {
            background: #dc3545;
            color: white;
            border-radius: 50%;
            padding: 0.25rem 0.5rem;
            font-size: 0.8rem;
            margin-left: 0.5rem;
        }

        .notification-actions {
            margin: 1rem 0;
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 5px;
        }

        .notifications-container {
            margin: 2rem 0;
        }

        .notification-item {
            display: flex;
            gap: 1rem;
            padding: 1.5rem;
            margin-bottom: 1rem;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-left: 4px solid #e9ecef;
            transition: all 0.3s;
        }

        .notification-item.unread {
            border-left-color: #1e3c72;
            background: #f8f9ff;
        }

        .notification-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
        }

        .notification-icon {
            font-size: 2rem;
            flex-shrink: 0;
        }

        .notification-content {
            flex: 1;
        }

        .notification-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 0.5rem;
        }

        .notification-header h4 {
            margin: 0;
            color: #1e3c72;
        }

        .notification-time {
            color: #666;
            font-size: 0.9rem;
        }

        .notification-message {
            margin: 0.5rem 0;
            color: #333;
            line-height: 1.5;
        }

        .notification-team {
            margin: 0.5rem 0;
            color: #666;
            font-size: 0.9rem;
        }

        .notification-actions {
            margin-top: 1rem;
        }

        .btn-sm {
            padding: 0.25rem 0.75rem;
            font-size: 0.8rem;
        }

        .read {
            opacity: 0.7;
        }

        .read .notification-header h4 {
            color: #666;
        }
    </style>
</body>
</html>
