<?php
session_start();
require_once 'config.php';

// Redirect non-logged-in users
if (empty($_SESSION['email'])) {
    header('Location: index.php');
    exit();
}

// Redirect non-admins
$role = strtolower($_SESSION['role'] ?? 'user');
if ($role !== 'admin') {
    header('Location: index.php');
    exit();
}

$userName = $_SESSION['name'] ?? 'Admin';

// Generate CSRF token for this session
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(24));
}
$csrfToken = $_SESSION['csrf_token'];

$genreOptions = ['Action','Comedy','Drama','Fantasy','Romance','Sci-Fi','Slice of Life'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OtakuView Admin</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="admin.css">
</head>

<body>
    <!-- Sidebar -->
    <aside class="admin-sidebar">
        <div class="admin-sidebar-title">OtakuView Admin</div>
        <nav>
            <a class="sidebar-item active" href="admin_page.php">Dashboard</a>
            <a class="sidebar-item" href="index.php">Home</a>
            <a class="sidebar-item" href="all-reviews.php">Reviews</a>
            <a class="sidebar-item" href="top-rated.php">Top Rated</a>
            <a class="sidebar-item sidebar-logout" href="logout.php">Logout</a>
        </nav>
    </aside>

    <!-- Main Panel -->
    <main class="admin-panel">
        <section class="admin-header">
            <h1>Admin — Anime Reviews</h1>
            <p class="mt-1 text-secondary">Welcome back, <?= htmlspecialchars($userName) ?>. Manage published and draft reviews below.</p>
        </section>

        <!-- Stats Cards -->
        <section class="stats-cards">
            <div class="stat-card">
                <div class="stat-card-label">Total Reviews</div>
                <div class="stat-card-value" id="totalReviews">—</div>
            </div>
            <div class="stat-card">
                <div class="stat-card-label">Published</div>
                <div class="stat-card-value" id="publishedReviews">—</div>
            </div>
            <div class="stat-card">
                <div class="stat-card-label">Drafts</div>
                <div class="stat-card-value" id="draftReviews">—</div>
            </div>
            <div class="stat-card">
                <div class="stat-card-label">Avg Rating</div>
                <div class="stat-card-value" id="avgRating">—</div>
            </div>
        </section>

        <section class="admin-grid">
            <!-- ── Add Review Form ── -->
            <form id="addReviewForm" method="POST" enctype="multipart/form-data" class="admin-form form-box">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                <h3 class="form-section-title">Add New Review</h3>

                <div class="form-group">
                    <label for="add_title">Anime Title</label>
                    <input id="add_title" name="title" class="form-input" placeholder="e.g. Steins;Gate" required>
                </div>

                <div class="form-group">
                    <label for="add_rating">Rating (0–10)</label>
                    <input id="add_rating" name="rating" type="number" step="0.1" min="0" max="10" class="form-input" placeholder="e.g. 9.5" required>
                </div>

                <div class="form-group form-group--column">
                    <label>Genres</label>
                    <div class="checkbox-list">
                        <?php foreach ($genreOptions as $g): ?>
                            <label>
                                <input type="checkbox" name="genres[]" value="<?= htmlspecialchars($g, ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars($g, ENT_QUOTES, 'UTF-8') ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="form-group">
                    <label for="add_description">Review</label>
                    <textarea id="add_description" name="description" class="form-textarea" placeholder="Write your review..." required></textarea>
                </div>

                <div class="form-group form-group--column">
                    <label for="add_image">Cover Image</label>
                    <input id="add_image" type="file" name="image" class="file-input" accept="image/*">
                    <img id="addImagePreview" alt="" class="image-preview">
                    <div class="small-note">Optional. JPG / PNG / GIF.</div>
                </div>

                <div class="form-group">
                    <label for="add_status">Status</label>
                    <select id="add_status" name="status" class="form-input">
                        <option value="draft">Save as Draft</option>
                        <option value="published">Publish Now</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary btn-full">Add Review</button>
            </form>

            <!-- ── Reviews Table ── -->
            <section class="admin-list">
                <div class="table-controls">
                    <input id="searchInput" type="text" placeholder="Search by title..."
                           class="form-input search-input">
                    <div class="filter-group">
                        <button class="filter-badge active" type="button" data-filter="all">All</button>
                        <button class="filter-badge" type="button" data-filter="published">Published</button>
                        <button class="filter-badge" type="button" data-filter="draft">Draft</button>
                    </div>
                </div>

                <div class="reviews-table-container">
                    <table id="reviewsTable" class="reviews-table">
                        <thead>
                            <tr>
                                <th>Cover</th>
                                <th>Title</th>
                                <th>Rating</th>
                                <th>Genres</th>
                                <th>Status</th>
                                <th class="th-actions">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="adminReviewsContainer">
                            <tr><td colspan="6">
                                <div class="no-reviews-state">
                                    <div class="no-reviews-state-icon"></div>
                                    <p>Loading reviews...</p>
                                </div>
                            </td></tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </section>

        <!-- ── Edit Modal ── -->
        <div id="editModalBackdrop" class="modal-backdrop" role="dialog" aria-modal="true">
            <div class="modal">
                <h3 class="modal-title">Edit Review</h3>

                <form id="editReviewForm" method="POST" enctype="multipart/form-data">
                    <input type="hidden" id="edit_csrf"  name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" id="edit_id"    name="id" value="">

                    <div class="form-group form-group--mb">
                        <label for="edit_title">Title</label>
                        <input id="edit_title" name="title" class="form-input" required>
                    </div>

                    <div class="form-group form-group--mb">
                        <label for="edit_rating">Rating</label>
                        <input id="edit_rating" name="rating" type="number" step="0.1" min="0" max="10" class="form-input" required>
                    </div>

                    <div class="form-group form-group--mb form-group--column">
                        <label>Genres</label>
                        <div class="checkbox-list">
                            <?php foreach ($genreOptions as $g): ?>
                                <label>
                                    <input type="checkbox" name="genres[]" value="<?= htmlspecialchars($g, ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars($g, ENT_QUOTES, 'UTF-8') ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="form-group form-group--mb">
                        <label for="edit_content">Review</label>
                        <textarea id="edit_content" name="content" class="form-textarea" required></textarea>
                    </div>

                    <div class="form-group form-group--mb form-group--column">
                        <label for="edit_image">Cover Image</label>
                        <input id="edit_image" type="file" name="image" class="file-input" accept="image/*">
                        <img id="editImagePreview" alt="" class="image-preview">
                        <div class="small-note">Leave blank to keep existing image.</div>
                    </div>

                    <div class="form-group form-group--mb form-group--row">
                        <label for="edit_is_published">Published</label>
                        <div class="checkbox-inline">
                            <input id="edit_is_published" name="is_published" type="checkbox" value="1">
                            <span class="small-note">Uncheck to set back to Draft.</span>
                        </div>
                    </div>

                    <div class="modal-actions">
                        <button id="editCancel" type="button" class="btn btn-secondary">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
        <script>
            window.csrfToken  = <?= json_encode($csrfToken) ?>;
            window.currentUser = {
                name    : <?= json_encode($userName) ?>,
                email   : <?= json_encode($_SESSION['email']) ?>,
                role    : <?= json_encode($role) ?>,
                isAdmin : true
            };
        </script>
    </main>

    <script src="admin-reviews.js"></script>
</body>
</html>
