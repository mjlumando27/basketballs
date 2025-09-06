<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../lib/Auth.php';
require_once __DIR__ . '/../lib/ChatManager.php';
require_once __DIR__ . '/../lib/TeamManager.php';

Auth::startSession();
Auth::checkSessionTimeout();
Auth::requireLogin();

$user = Auth::getCurrentUser();
$chatManager = new ChatManager();
$teamManager = new TeamManager();

// Get user's team
$team = $teamManager->getTeamByUserId($user['id']);
if (!$team) {
    header('Location: ' . BASE_URL . '/public/register.php');
    exit;
}

// Handle message sending
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['send_message'])) {
        $message = trim($_POST['message']);
        if (!empty($message)) {
            try {
                $chatManager->sendMessage($team['id'], $user['id'], $message);
                header('Location: ' . BASE_URL . '/public/team_chat.php');
                exit;
            } catch (Exception $e) {
                $error = $e->getMessage();
            }
        }
    }
    
    if (isset($_POST['upload_file'])) {
        if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
            try {
                $filename = $chatManager->uploadFile($team['id'], $user['id'], $_FILES['file']);
                $chatManager->sendMessage($team['id'], $user['id'], 'Shared a file: ' . $_FILES['file']['name'], 'file', $filename);
                header('Location: ' . BASE_URL . '/public/team_chat.php');
                exit;
            } catch (Exception $e) {
                $error = $e->getMessage();
            }
        }
    }
    
    if (isset($_POST['delete_message'])) {
        try {
            $chatManager->deleteMessage($_POST['message_id'], $user['id']);
            header('Location: ' . BASE_URL . '/public/team_chat.php');
            exit;
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }
}

$messages = $chatManager->getTeamMessages($team['id'], 50);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Team Chat - <?php echo htmlspecialchars($team['name']); ?></title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/public/css/style.css">
    <meta http-equiv="refresh" content="30"> <!-- Auto-refresh every 30 seconds -->
</head>
<body>
    <header class="header">
        <div class="container">
            <h1 class="logo"><?php echo APP_NAME; ?></h1>
            <nav class="nav">
                <a href="<?php echo BASE_URL; ?>/public/index.php" class="nav-link">Home</a>
                <a href="<?php echo BASE_URL; ?>/public/manage_team.php" class="nav-link">My Team</a>
                <a href="<?php echo BASE_URL; ?>/public/team_chat.php" class="nav-link">Team Chat</a>
                <a href="<?php echo BASE_URL; ?>/public/schedule.php" class="nav-link">Schedule</a>
                <a href="<?php echo BASE_URL; ?>/public/standings.php" class="nav-link">Standings</a>
                
                <span class="user-info">Welcome, <?php echo htmlspecialchars($user['full_name']); ?></span>
                <a href="<?php echo BASE_URL; ?>/public/logout.php" class="nav-link">Logout</a>
            </nav>
        </div>
    </header>

    <main class="main">
        <div class="container">
            <div class="hero">
                <h2>💬 Team Chat - <?php echo htmlspecialchars($team['name']); ?></h2>
                <p>Communicate with your team members in real-time.</p>
            </div>

            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <div class="chat-container">
                <div class="chat-messages" id="chatMessages">
                    <?php if (empty($messages)): ?>
                        <div class="no-messages">
                            <p>No messages yet. Start the conversation!</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($messages as $message): ?>
                            <div class="message <?php echo $message['user_id'] == $user['id'] ? 'own-message' : 'other-message'; ?>">
                                <div class="message-header">
                                    <span class="sender-name">
                                        <?php echo htmlspecialchars($message['sender_name']); ?>
                                        <?php if ($message['sender_role'] === 'admin'): ?>
                                            <span class="admin-badge">Admin</span>
                                        <?php endif; ?>
                                    </span>
                                    <span class="message-time">
                                        <?php echo date('M d, g:i A', strtotime($message['created_at'])); ?>
                                    </span>
                                </div>
                                
                                <div class="message-content">
                                    <?php if ($message['message_type'] === 'text'): ?>
                                        <p><?php echo nl2br(htmlspecialchars($message['message'])); ?></p>
                                    <?php elseif ($message['message_type'] === 'file'): ?>
                                        <div class="file-message">
                                            <span class="file-icon">📎</span>
                                            <a href="<?php echo UPLOAD_URL . '/chat/' . htmlspecialchars($message['file_path']); ?>" 
                                               target="_blank" class="file-link">
                                                <?php echo htmlspecialchars($message['message']); ?>
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <?php if ($message['user_id'] == $user['id']): ?>
                                    <div class="message-actions">
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="message_id" value="<?php echo $message['id']; ?>">
                                            <button type="submit" name="delete_message" class="btn btn-sm btn-danger" 
                                                    onclick="return confirm('Delete this message?')">
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div class="chat-input">
                    <form method="POST" class="message-form">
                        <div class="input-group">
                            <input type="text" name="message" placeholder="Type your message..." 
                                   class="message-input" required>
                            <button type="submit" name="send_message" class="btn btn-primary">
                                Send
                            </button>
                        </div>
                    </form>
                    
                    <form method="POST" enctype="multipart/form-data" class="file-form">
                        <div class="input-group">
                            <input type="file" name="file" accept="image/*,application/pdf,text/plain" 
                                   class="file-input" onchange="this.form.submit()">
                            <button type="submit" name="upload_file" class="btn btn-secondary">
                                📎 Attach File
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </main>

    <footer class="footer">
        <div class="container">
            <p>&copy; 2024 <?php echo APP_NAME; ?>. All rights reserved.</p>
        </div>
    </footer>

    <style>
        .chat-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            overflow: hidden;
            height: 600px;
            display: flex;
            flex-direction: column;
        }

        .chat-messages {
            flex: 1;
            padding: 1rem;
            overflow-y: auto;
            background: #f8f9fa;
        }

        .no-messages {
            text-align: center;
            color: #666;
            padding: 2rem;
        }

        .message {
            margin-bottom: 1rem;
            padding: 1rem;
            border-radius: 10px;
            max-width: 70%;
        }

        .own-message {
            background: #1e3c72;
            color: white;
            margin-left: auto;
        }

        .other-message {
            background: white;
            color: #333;
            border: 1px solid #e9ecef;
        }

        .message-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.5rem;
        }

        .sender-name {
            font-weight: 600;
            font-size: 0.9rem;
        }

        .admin-badge {
            background: #dc3545;
            color: white;
            padding: 0.1rem 0.5rem;
            border-radius: 10px;
            font-size: 0.7rem;
            margin-left: 0.5rem;
        }

        .message-time {
            font-size: 0.8rem;
            opacity: 0.7;
        }

        .message-content p {
            margin: 0;
            line-height: 1.4;
        }

        .file-message {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .file-icon {
            font-size: 1.2rem;
        }

        .file-link {
            color: inherit;
            text-decoration: underline;
        }

        .file-link:hover {
            opacity: 0.8;
        }

        .message-actions {
            margin-top: 0.5rem;
        }

        .chat-input {
            padding: 1rem;
            background: white;
            border-top: 1px solid #e9ecef;
        }

        .message-form,
        .file-form {
            margin-bottom: 0.5rem;
        }

        .input-group {
            display: flex;
            gap: 0.5rem;
        }

        .message-input {
            flex: 1;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 25px;
            outline: none;
        }

        .message-input:focus {
            border-color: #1e3c72;
        }

        .file-input {
            flex: 1;
            padding: 0.5rem;
            border: 1px solid #ddd;
            border-radius: 5px;
        }

        .btn-sm {
            padding: 0.25rem 0.75rem;
            font-size: 0.8rem;
        }

        @media (max-width: 768px) {
            .chat-container {
                height: 500px;
            }
            
            .message {
                max-width: 85%;
            }
            
            .input-group {
                flex-direction: column;
            }
            
            .message-input,
            .file-input {
                margin-bottom: 0.5rem;
            }
        }
    </style>

    <script>
        // Auto-scroll to bottom
        function scrollToBottom() {
            const chatMessages = document.getElementById('chatMessages');
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }

        // Scroll to bottom on page load
        window.onload = scrollToBottom;

        // Auto-scroll when new messages arrive (on refresh)
        setTimeout(scrollToBottom, 100);
    </script>
</body>
</html>
