<?php
session_start();
require_once 'config.php';

// Redirect to login/register if not logged in
if (empty($_SESSION['email'])) {
    $haveUsers = false;
    if ($conn) {
        $res = @pg_query($conn, "SELECT COUNT(*) AS c FROM users");
        if ($res) {
            $row       = pg_fetch_assoc($res);
            $haveUsers = (intval($row['c'] ?? 0) > 0);
        }
    }
    header('Location: ' . ($haveUsers ? 'login.php' : 'register.php'));
    exit();
}

$role     = strtolower($_SESSION['role'] ?? 'user');
$userName = $_SESSION['name'] ?? 'User';
$isAdmin  = ($role === 'admin');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OtakuView — Home</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>

<!-- Navbar -->
<nav class="navbar">
    <div class="container">
        <div class="navbar-content">
            <div class="logo">OTAKUVIEW</div>
            <ul class="nav-links">
                <li><a href="index.php"       class="nav-link active">Home</a></li>
                <li><a href="all-reviews.php" class="nav-link">Reviews</a></li>
                <li><a href="top-rated.php"   class="nav-link">Top Rated</a></li>
                <?php if ($isAdmin): ?>
                    <li><a href="admin_page.php" class="nav-link admin-nav-link">⚙ Admin</a></li>
                <?php endif; ?>
                <li><a href="logout.php" class="nav-link">Logout</a></li>
            </ul>
        </div>
    </div>
</nav>

<!-- Hero -->
<header class="hero">
    <video autoplay muted loop playsinline class="hero-video">
        <source src="poster/bg.mp4" type="video/mp4">
    </video>
    <div class="hero-overlay"></div>
    <div class="hero-content">
        <div class="hero-label">Welcome back, <?= htmlspecialchars($userName) ?></div>
        <h1 class="hero-title">
            The <span class="highlight">Otaku</span> Corner
        </h1>
        <p class="hero-description">
            Honest reviews, thoughtful ratings, and deep dives<br>
            into the world of anime. Curated by our admin.
        </p>
        <div class="hero-buttons">
            <a href="all-reviews.php" class="btn btn-primary">Browse Reviews</a>
            <a href="top-rated.php"   class="btn btn-secondary">Top Rated</a>
        </div>
    </div>
</header>

<main class="container">

    <!-- Latest Reviews -->
    <section class="latest-section">
        <div class="section-header">
            <div>
                <h2>Latest Reviews</h2>
                <p>Fresh picks added by the admin.</p>
            </div>
            <a href="all-reviews.php" class="view-all">View All →</a>
        </div>

        <div class="anime-grid">
            <?php
            $res = pg_query($conn,
                "SELECT id, title, description, rating, image_path, genres
                 FROM reviews
                 WHERE status = 'published'
                 ORDER BY created_at DESC
                 LIMIT 6"
            );

            if ($res && pg_num_rows($res) > 0):
                while ($r = pg_fetch_assoc($res)):
                    $title   = htmlspecialchars($r['title']);
                    $excerpt = strlen($r['description']) > 200
                        ? htmlspecialchars(substr($r['description'], 0, 200)) . '...'
                        : htmlspecialchars($r['description']);
                    $img     = !empty($r['image_path']) ? htmlspecialchars($r['image_path']) : 'poster/default.jpg';
                    $rating  = htmlspecialchars($r['rating'] ?? '');

                    $genresRaw = trim($r['genres'] ?? '', '{}');
                    $genreList = [];
                    if ($genresRaw) {
                        preg_match_all('/"([^"\\\\]*(?:\\\\.[^"\\\\]*)*)"|([^,]+)/', $genresRaw, $m);
                        foreach ($m[0] as $g) {
                            $g = trim(trim($g), '"');
                            if ($g !== '') $genreList[] = $g;
                        }
                    }
            ?>
                <article class="anime-card">
                    <div class="anime-image">
                        <img src="<?= $img ?>" alt="<?= $title ?>" loading="lazy">
                        <div class="rating-badge">⭐ <?= $rating ?></div>
                    </div>
                    <?php if (!empty($genreList)): ?>
                    <div class="anime-genres">
                        <?php foreach (array_slice($genreList, 0, 2) as $g): ?>
                            <span class="genre <?= strtolower(str_replace([' ','-'], '', $g)) ?>">
                                <?= htmlspecialchars($g) ?>
                            </span>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                    <h3><?= $title ?></h3>
                    <p><?= $excerpt ?></p>
                    <a href="all-reviews.php" class="read-more">See All Reviews →</a>
                </article>
            <?php
                endwhile;
            else:
            ?>
                <div class="no-items" style="grid-column:1/-1; padding:80px 0; text-align:center;">
                    <div style="font-size:52px; margin-bottom:16px;">🎌</div>
                    <h3 style="font-size:20px; color:var(--text-secondary); margin-bottom:8px;">No reviews yet</h3>
                    <p style="color:var(--text-muted);">Check back soon — new reviews are coming!</p>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Top Rated Teaser -->
    <?php
    $topRes = pg_query($conn,
        "SELECT title, rating, image_path
         FROM reviews
         WHERE status = 'published' AND rating IS NOT NULL
         ORDER BY rating::numeric DESC
         LIMIT 3"
    );
    if ($topRes && pg_num_rows($topRes) > 0):
    ?>
    <section style="margin-bottom:80px;">
        <div class="section-header">
            <div>
                <h2>Top Rated</h2>
                <p>The highest-scored anime on the site right now.</p>
            </div>
            <a href="top-rated.php" class="view-all">Full Rankings →</a>
        </div>

        <div class="top-teaser-grid">
            <?php
            $pos    = 1;
            $medals = ['🥇','🥈','🥉'];
            while ($r = pg_fetch_assoc($topRes)):
                $title  = htmlspecialchars($r['title']);
                $rating = htmlspecialchars($r['rating'] ?? '');
                $img    = !empty($r['image_path']) ? htmlspecialchars($r['image_path']) : 'poster/default.jpg';
            ?>
            <a href="top-rated.php" class="top-teaser-card">
                <img src="<?= $img ?>" alt="<?= $title ?>">
                <div class="top-teaser-overlay">
                    <div class="top-teaser-medal"><?= $medals[$pos-1] ?? '#'.$pos ?></div>
                    <div class="top-teaser-info">
                        <div class="top-teaser-title"><?= $title ?></div>
                        <div class="top-teaser-rating">⭐ <?= $rating ?> / 10</div>
                    </div>
                </div>
            </a>
            <?php $pos++; endwhile; ?>
        </div>
    </section>
    <?php endif; ?>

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

</body>
</html>
