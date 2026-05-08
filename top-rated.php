<?php
/* top-rated.php
   Shows the top-rated anime in two sections:
   1. Podium  — top 3 displayed as poster cards with medal icons (🥇🥈🥉)
   2. Full list — 4th place onwards as horizontal rows (NO extra icons,
      only the rank number and the ⭐ star rating are kept)
*/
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
    <title>Top Rated — OtakuView</title>
    <!-- Main site stylesheet -->
    <link rel="stylesheet" href="styles.css">
    <!-- Top-rated specific styles (podium + ranked list fixes) -->
    <link rel="stylesheet" href="top-rated.css">
</head>
<body>

<!-- ── Navbar ─────────────────────────────────────────────── -->
<nav class="navbar">
    <div class="container">
        <div class="navbar-content">
            <div class="logo">OTAKUVIEW</div>
            <ul class="nav-links">
                <li><a href="index.php"       class="nav-link">Home</a></li>
                <li><a href="all-reviews.php" class="nav-link">Reviews</a></li>
                <li><a href="top-rated.php"   class="nav-link active">Top Rated</a></li>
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

    <!-- ── Page Header ──────────────────────────────────────── -->
    <section class="page-header top-rated-header">
        <h1>Top Rated Anime</h1>
        <p>The definitive ranking. Only the truly exceptional make it to the top.</p>
    </section>

    <?php
    /* Fetch up to 10 published reviews ordered by rating descending */
    $res = pg_query($conn,
        "SELECT id, title, description, rating, image_path, genres
         FROM reviews
         WHERE status = 'published' AND rating IS NOT NULL
         ORDER BY rating::numeric DESC, created_at DESC
         LIMIT 10"
    );

    $allRows = [];
    if ($res) {
        while ($r = pg_fetch_assoc($res)) $allRows[] = $r;
    }
    ?>

    <?php if (empty($allRows)): ?>
        <!-- Empty state — no reviews published yet -->
        <div style="text-align:center; padding:80px 0; color:var(--text-muted);">
            <div style="font-size:52px; margin-bottom:16px;"></div>
            <h3 style="font-size:20px; color:var(--text-secondary); margin-bottom:8px;">No rankings yet</h3>
            <p>Reviews will appear here once the admin publishes them.</p>
        </div>

    <?php else: ?>

        <!-- ── Section 1: Top 3 Podium ──────────────────────── -->
        <?php if (count($allRows) >= 1): ?>
        <section class="podium-section">
            <div class="podium-grid">
                <?php
                /*
                 * Classic podium layout: 2nd | 1st | 3rd
                 * If fewer than 3 reviews exist, show them left-to-right.
                 */
                $podiumOrder = [];
                if (count($allRows) >= 3) {
                    /* Standard podium order */
                    $podiumOrder[] = ['data' => $allRows[1], 'rank' => 2, 'medal' => '🥈'];
                    $podiumOrder[] = ['data' => $allRows[0], 'rank' => 1, 'medal' => '🥇'];
                    $podiumOrder[] = ['data' => $allRows[2], 'rank' => 3, 'medal' => '🥉'];
                } else {
                    /* Fewer than 3 — just show them in order */
                    $medals = ['🥇', '🥈', '🥉'];
                    foreach (array_slice($allRows, 0, 3) as $i => $r) {
                        $podiumOrder[] = ['data' => $r, 'rank' => $i + 1, 'medal' => $medals[$i]];
                    }
                }

                foreach ($podiumOrder as $p):
                    $r      = $p['data'];
                    $title  = htmlspecialchars($r['title']);
                    $rating = htmlspecialchars($r['rating'] ?? '');
                    $img    = !empty($r['image_path'])
                                ? htmlspecialchars($r['image_path'])
                                : 'poster/default.jpg';
                ?>
                <!-- Podium card: medal icon (🥇🥈🥉) and ⭐ star are KEPT here -->
                <div class="podium-card rank-<?= $p['rank'] ?>">
                    <!-- Cover image — fixed aspect ratio via CSS so all 3 are aligned -->
                    <img src="<?= $img ?>"
                         alt="<?= $title ?>"
                         class="podium-img"
                         loading="lazy">
                    <div class="podium-info">
                        <!-- Medal emoji kept: only top 1, 2, 3 show this -->
                        <div class="podium-medal"><?= $p['medal'] ?></div>
                        <div class="podium-title"><?= $title ?></div>
                        <!-- ⭐ star kept on all cards per the requirements -->
                        <div class="podium-rating">⭐ <?= $rating ?> / 10</div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <!-- ── Section 2: Full Rankings (4th place onwards) ─── -->
        <?php
        /*
         * If 3 or more rows exist, the ranked list starts at index 3 (4th place).
         * If fewer than 3, we don't show the ranked list (all were in the podium).
         */
        $listStart  = (count($allRows) >= 3) ? 3 : count($allRows);
        $listRows   = array_slice($allRows, $listStart);
        $listOffset = $listStart + 1;   /* rank number shown in the badge (#4, #5 …) */
        ?>

        <?php if (!empty($listRows)): ?>
        <section style="margin-bottom:80px;">
            <h3 class="ranked-section-title">Full Rankings</h3>
            <div class="ranked-list">
                <?php
                $pos = $listOffset;
                foreach ($listRows as $r):
                    /* Truncate long descriptions to 220 characters */
                    $title   = htmlspecialchars($r['title']);
                    $excerpt = strlen($r['description']) > 220
                        ? htmlspecialchars(substr($r['description'], 0, 220)) . '...'
                        : htmlspecialchars($r['description']);
                    $img     = !empty($r['image_path'])
                                ? htmlspecialchars($r['image_path'])
                                : 'poster/default.jpg';
                    $rating  = htmlspecialchars($r['rating'] ?? '');

                    /* Parse PostgreSQL TEXT[] genres into a PHP array */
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
                <!-- Ranked row: NO medal icons, NO extra icons on the container.
                     Only the rank NUMBER (#4, #5 …) and the ⭐ star are shown. -->
                <article class="ranked-item">

                    <!-- Rank number badge (#4, #5 …) — no emoji icon here -->
                    <div class="rank-badge">#<?= $pos ?></div>

                    <!-- Cover image — fixed size (200×200px) so all rows align -->
                    <div class="rank-image">
                        <img src="<?= $img ?>" alt="<?= $title ?>" loading="lazy">
                    </div>

                    <!-- Text content: genres, title, excerpt, rating -->
                    <div class="rank-content">

                        <!-- Genre pills (optional, shown if genres exist) -->
                        <?php if (!empty($genreList)): ?>
                        <div class="anime-genres" style="padding:0 0 8px;">
                            <?php foreach (array_slice($genreList, 0, 3) as $g): ?>
                                <span class="genre <?= strtolower(str_replace([' ', '-'], '', $g)) ?>">
                                    <?= htmlspecialchars($g) ?>
                                </span>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>

                        <!-- Anime title -->
                        <h3><?= $title ?></h3>

                        <!-- Short excerpt from the review -->
                        <p><?= $excerpt ?></p>

                        <!-- ⭐ star kept — only this icon is allowed per requirements -->
                        <div class="rating-badge" style="display:inline-flex; margin:8px 0 0;">
                            ⭐ <?= $rating ?> / 10
                        </div>

                    </div>
                </article>
                <?php $pos++; endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

    <?php endif; ?>

</main>

<!-- ── Footer ─────────────────────────────────────────────── -->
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

<!-- jQuery (used by other scripts on the site) -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<!-- Main site script -->
<script src="script.js"></script>
</body>
</html>
