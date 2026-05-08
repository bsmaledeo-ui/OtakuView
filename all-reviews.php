<?php
session_start();
require_once 'config.php';

$isLoggedIn = !empty($_SESSION['email']);
$role       = strtolower($_SESSION['role'] ?? 'user');
$isAdmin    = ($role === 'admin');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Reviews — OtakuView</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="all_reviews.css">
</head>
<body>

<!-- Navbar -->
<nav class="navbar">
    <div class="container">
        <div class="navbar-content">
            <div class="logo">OTAKUVIEW</div>
            <ul class="nav-links">
                <li><a href="index.php"       class="nav-link">Home</a></li>
                <li><a href="all-reviews.php" class="nav-link active">Reviews</a></li>
                <li><a href="top-rated.php"   class="nav-link">Top Rated</a></li>
                <?php if ($isLoggedIn): ?>
                    <?php if ($isAdmin): ?>
                        <li><a href="admin_page.php" class="nav-link admin-nav-link">⚙ Admin</a></li>
                    <?php endif; ?>
                    <li><a href="logout.php" class="nav-link">Logout</a></li>
                <?php else: ?>
                    <li><a href="login.php"    class="nav-link">Login</a></li>
                    <li><a href="register.php" class="nav-link">Register</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<main class="container">

    <section class="page-header">
        <h1>All Reviews</h1>
        <p>Browse the complete collection of anime reviews, curated by our admin.</p>
    </section>

    <!-- Search -->
    <div class="search-bar-section">
        <input type="text" class="search-bar" id="reviewSearch" placeholder="Search by title...">
    </div>

    <!-- Genre Filter -->
    <div class="filter-tags" id="filterTags">
        <button class="filter-tag active" data-genre="all">All</button>
        <button class="filter-tag" data-genre="action">Action</button>
        <button class="filter-tag" data-genre="comedy">Comedy</button>
        <button class="filter-tag" data-genre="drama">Drama</button>
        <button class="filter-tag" data-genre="fantasy">Fantasy</button>
        <button class="filter-tag" data-genre="romance">Romance</button>
        <button class="filter-tag" data-genre="sci-fi">Sci-Fi</button>
        <button class="filter-tag" data-genre="slice of life">Slice of Life</button>
    </div>

    <!-- Reviews Grid -->
    <div class="anime-grid" id="reviewsContainer">
        <div class="loading-state">
            <div class="loading-icon">⏳</div>
            <p>Loading reviews...</p>
        </div>
    </div>

    <!-- No Results -->
    <div id="noResultsMsg" class="no-results-msg">
        <div class="no-results-icon">🔍</div>
        <h3>No reviews found</h3>
        <p>Try a different search term or genre filter.</p>
    </div>

</main>

<!-- Footer -->
<footer class="footer">
    <div class="container">
        <div class="footer-content">
            <div class="footer-section">
                <h4>OTAKUVIEW</h4>
                <p>Honest reviews and deep dives into the world of anime. Exploring the medium one masterpiece at a time.</p>
            </div>
            <div class="footer-section">
                <h4>Quick Links</h4>
                <ul>
                    <li><a href="index.php">Home</a></li>
                    <li><a href="all-reviews.php">All Reviews</a></li>
                    <li><a href="top-rated.php">Top Rated</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h4>Connect</h4>
                <div class="social-links">
                    <a href="#" class="social-icon" title="Twitter">𝕏</a>
                    <a href="#" class="social-icon" title="YouTube">🎬</a>
                    <a href="#" class="social-icon" title="Instagram">📱</a>
                </div>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; 2026 OtakuView. All rights reserved.</p>
        </div>
    </div>
</footer>

<script src="all-reviews.js"></script>
</body>
</html>
