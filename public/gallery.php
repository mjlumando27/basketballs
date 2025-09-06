<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../lib/Auth.php';
require_once __DIR__ . '/../lib/PhotoManager.php';

Auth::startSession();
Auth::checkSessionTimeout();

$photoManager = new PhotoManager();
$albums = $photoManager->getAlbums(null, true); // Get public albums
$recentPhotos = $photoManager->getPublicPhotos(12);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Photo Gallery - <?php echo APP_NAME; ?></title>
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
                <h2>📸 Photo Gallery</h2>
                <p>Game highlights, team photos, and league memories.</p>
            </div>

            <!-- Recent Photos -->
            <?php if (!empty($recentPhotos)): ?>
                <div class="gallery-section">
                    <h3>Recent Photos</h3>
                    <div class="photo-grid">
                        <?php foreach ($recentPhotos as $photo): ?>
                            <div class="photo-item" onclick="openModal('<?php echo UPLOAD_URL . '/photos/' . htmlspecialchars($photo['filename']); ?>', '<?php echo htmlspecialchars($photo['caption'] ?? ''); ?>')">
                                <img src="<?php echo UPLOAD_URL . '/photos/' . htmlspecialchars($photo['filename']); ?>" 
                                     alt="<?php echo htmlspecialchars($photo['caption'] ?? 'Photo'); ?>"
                                     loading="lazy">
                                <?php if (!empty($photo['caption'])): ?>
                                    <div class="photo-caption">
                                        <p><?php echo htmlspecialchars($photo['caption']); ?></p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Photo Albums -->
            <div class="gallery-section">
                <h3>Photo Albums</h3>
                <?php if (empty($albums)): ?>
                    <div class="alert alert-info">
                        <p>No photo albums available yet.</p>
                    </div>
                <?php else: ?>
                    <div class="albums-grid">
                        <?php foreach ($albums as $album): ?>
                            <div class="album-card" onclick="viewAlbum(<?php echo $album['id']; ?>)">
                                <div class="album-preview">
                                    <?php
                                    $photos = $photoManager->getAlbumPhotos($album['id']);
                                    if (!empty($photos)): ?>
                                        <img src="<?php echo UPLOAD_URL . '/photos/' . htmlspecialchars($photos[0]['filename']); ?>" 
                                             alt="<?php echo htmlspecialchars($album['name']); ?>">
                                        <div class="photo-count">
                                            <span class="count-icon">📷</span>
                                            <span class="count-number"><?php echo count($photos); ?></span>
                                        </div>
                                    <?php else: ?>
                                        <div class="no-photos">
                                            <span class="no-photos-icon">📷</span>
                                            <p>No photos yet</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="album-info">
                                    <h4><?php echo htmlspecialchars($album['name']); ?></h4>
                                    <?php if (!empty($album['description'])): ?>
                                        <p><?php echo htmlspecialchars($album['description']); ?></p>
                                    <?php endif; ?>
                                    <?php if ($album['team_name']): ?>
                                        <p class="album-team">Team: <?php echo htmlspecialchars($album['team_name']); ?></p>
                                    <?php endif; ?>
                                    <p class="album-date"><?php echo date('M d, Y', strtotime($album['created_at'])); ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Photo Modal -->
    <div id="photoModal" class="modal" onclick="closeModal()">
        <div class="modal-content" onclick="event.stopPropagation()">
            <span class="close" onclick="closeModal()">&times;</span>
            <img id="modalImage" src="" alt="">
            <div id="modalCaption" class="modal-caption"></div>
        </div>
    </div>

    <footer class="footer">
        <div class="container">
            <p>&copy; 2024 <?php echo APP_NAME; ?>. All rights reserved.</p>
        </div>
    </footer>

    <style>
        .gallery-section {
            margin: 2rem 0;
        }

        .photo-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 1rem;
            margin: 1rem 0;
        }

        .photo-item {
            position: relative;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            cursor: pointer;
            transition: transform 0.3s;
        }

        .photo-item:hover {
            transform: scale(1.05);
        }

        .photo-item img {
            width: 100%;
            height: 200px;
            object-fit: cover;
        }

        .photo-caption {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: linear-gradient(transparent, rgba(0,0,0,0.7));
            color: white;
            padding: 1rem;
        }

        .photo-caption p {
            margin: 0;
            font-size: 0.9rem;
        }

        .albums-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin: 1rem 0;
        }

        .album-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            overflow: hidden;
            cursor: pointer;
            transition: transform 0.3s;
        }

        .album-card:hover {
            transform: translateY(-5px);
        }

        .album-preview {
            position: relative;
            height: 200px;
            overflow: hidden;
        }

        .album-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .photo-count {
            position: absolute;
            top: 10px;
            right: 10px;
            background: rgba(0,0,0,0.7);
            color: white;
            padding: 0.5rem;
            border-radius: 20px;
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }

        .no-photos {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 100%;
            color: #666;
        }

        .no-photos-icon {
            font-size: 3rem;
            margin-bottom: 0.5rem;
        }

        .album-info {
            padding: 1.5rem;
        }

        .album-info h4 {
            margin: 0 0 0.5rem 0;
            color: #1e3c72;
        }

        .album-info p {
            margin: 0.25rem 0;
            color: #666;
            font-size: 0.9rem;
        }

        .album-team {
            color: #1e3c72 !important;
            font-weight: 500;
        }

        .album-date {
            font-style: italic;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.9);
        }

        .modal-content {
            position: relative;
            margin: auto;
            padding: 0;
            width: 90%;
            max-width: 800px;
            top: 50%;
            transform: translateY(-50%);
        }

        .close {
            position: absolute;
            top: 15px;
            right: 35px;
            color: #f1f1f1;
            font-size: 40px;
            font-weight: bold;
            cursor: pointer;
            z-index: 1001;
        }

        .close:hover {
            color: #bbb;
        }

        #modalImage {
            width: 100%;
            height: auto;
            border-radius: 10px;
        }

        .modal-caption {
            text-align: center;
            color: #ccc;
            padding: 1rem;
            font-size: 1.1rem;
        }
    </style>

    <script>
        function openModal(imageSrc, caption) {
            const modal = document.getElementById('photoModal');
            const modalImg = document.getElementById('modalImage');
            const modalCaption = document.getElementById('modalCaption');
            
            modal.style.display = 'block';
            modalImg.src = imageSrc;
            modalCaption.textContent = caption;
        }

        function closeModal() {
            document.getElementById('photoModal').style.display = 'none';
        }

        function viewAlbum(albumId) {
            window.location.href = '<?php echo BASE_URL; ?>/public/album.php?id=' + albumId;
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('photoModal');
            if (event.target === modal) {
                closeModal();
            }
        }
    </script>
</body>
</html>
