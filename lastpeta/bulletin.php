<?php
session_start();
require_once 'config.php';

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

if (empty($_SESSION['email'])) {
    header('Location: index.php');
    exit();
}

$role = strtolower($_SESSION['role'] ?? 'user');
$userName = $_SESSION['name'] ?? 'User';
$isAdmin = ($role === 'admin');
$calendarLink = $isAdmin ? 'admin_page.php' : 'dashboard.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="Cache-Control" content="no-store, no-cache, must-revalidate, max-age=0">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>Bulletin Board - SLSU Events</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="admin-calendar.css">
    <link rel="stylesheet" href="bulletin.css">
</head>
<body class="admin-page">
    <div class="admin-header">
        <img src="assets/logo.png" alt="SLSU Logo" class="header-logo">
        <div class="admin-title">SLSU Events</div>
        <div class="admin-actions">
            <a href="<?= $calendarLink ?>" class="nav-link"><i class="fas fa-calendar"></i> Calendar</a>
            <a href="about.php" class="nav-link"><i class="fas fa-info-circle"></i> About</a>
            <a href="bulletin.php" class="nav-link active"><i class="fas fa-bell"></i> Bulletin Board</a>
            <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>

    <div class="container">
        <div class="freedom-wall-input-section">
            <div class="section-header">
                <h2><i class="fas fa-pen-fancy"></i> Share Your Thoughts</h2>
                <p class="section-intro">Express yourself and connect with the community</p>
            </div>
            <div class="form-box">
                <form class="freedom-post-form" id="freedomPostForm">
                    <div class="form-group">
                        <label for="freedomPostText" style="display:none;">Post</label>
                        <textarea id="freedomPostText" placeholder="What's on your mind?" maxlength="500" required></textarea>
                    </div>
                    <div class="form-footer">
                        <span class="char-count"><span id="charCount">0</span>/500</span>
                        <button type="submit" class="add-btn btn btn-primary"><i class="fas fa-paper-plane"></i> Post</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="freedom-wall-posts-section">
            <div class="section-header">
                <h2><i class="fas fa-comments"></i> Freedom Wall</h2>
                <p class="section-intro">See what others are sharing with the community</p>
            </div>
            <div class="freedom-posts" id="freedomPosts"></div>
        </div>
    </div>

    <script>
        window.currentUser = {
            name: <?= json_encode($userName); ?>,
            email: <?= json_encode($_SESSION['email']); ?>,
            role: <?= json_encode($role); ?>,
            isAdmin: <?= json_encode($isAdmin); ?>
        };
    </script>
    <script src="bulletin.js"></script>
</body>
</html>
