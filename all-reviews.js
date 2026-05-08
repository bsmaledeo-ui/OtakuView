// ============================================================
// OtakuView — All Reviews Page  (all-reviews.js)
// Handles: fetch reviews, render cards, search, genre filter
// ============================================================
(function () {
    'use strict';

    var allReviews  = [];
    var activeGenre = 'all';
    var searchQuery = '';

    // Safely escape a value for HTML output
    function escapeHtml(str) {
        if (!str) return '';
        return String(str).replace(/[&<>"']/g, function (s) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[s];
        });
    }

    // Return a hex colour based on the numeric rating
    function getRatingColor(r) {
        var n = parseFloat(r) || 0;
        if (n >= 8) return '#22c55e';
        if (n >= 6) return '#f59e0b';
        return '#ef4444';
    }

    // Render the filtered review cards into the grid
    function render(reviews) {
        var container = document.getElementById('reviewsContainer');
        var noResults = document.getElementById('noResultsMsg');
        if (!container) return;

        if (!reviews.length) {
            container.innerHTML = '';
            if (noResults) noResults.style.display = 'block';
            return;
        }
        if (noResults) noResults.style.display = 'none';

        container.innerHTML = reviews.map(function (r) {
            var excerpt = r.content && r.content.length > 200
                ? r.content.slice(0, 200) + '...'
                : (r.content || '');
            var img    = r.image ? escapeHtml(r.image) : 'poster/default.jpg';
            var genres = Array.isArray(r.genres) ? r.genres : [];
            var rColor = getRatingColor(r.rating);

            var genresHtml = genres.slice(0, 2).map(function (g) {
                return '<span class="genre ' + escapeHtml(g.toLowerCase().replace(/[\s\-]/g, '')) + '">' + escapeHtml(g) + '</span>';
            }).join('');

            // Each card links to the individual review page
            return (
                '<a href="review.php?id=' + encodeURIComponent(r.id) + '" class="anime-card" style="text-decoration:none;color:inherit;cursor:pointer;">' +
                    '<div class="anime-image">' +
                        '<img src="' + img + '" alt="' + escapeHtml(r.title) + '" loading="lazy">' +
                        '<div class="rating-badge" style="background:rgba(8,13,26,0.85);backdrop-filter:blur(8px);border:1px solid rgba(255,255,255,0.12);color:#fff;">' +
                            '<span style="color:' + rColor + ';">⭐</span> ' + escapeHtml(String(r.rating || '')) +
                        '</div>' +
                    '</div>' +
                    (genresHtml ? '<div class="anime-genres">' + genresHtml + '</div>' : '') +
                    '<h3>' + escapeHtml(r.title) + '</h3>' +
                    '<p>' + escapeHtml(excerpt) + '</p>' +
                    '<span class="read-more">Read Full Review →</span>' +
                '</a>'
            );
        }).join('');
    }

    // Filter reviews by active genre and search query, then re-render
    function applyFilters() {
        var filtered = allReviews.filter(function (r) {
            var genres     = Array.isArray(r.genres) ? r.genres.map(function (g) { return g.toLowerCase(); }) : [];
            var matchGenre = activeGenre === 'all' || genres.includes(activeGenre);
            var matchSearch = !searchQuery ||
                (r.title   || '').toLowerCase().includes(searchQuery) ||
                (r.content || '').toLowerCase().includes(searchQuery);
            return matchGenre && matchSearch;
        });
        render(filtered);
    }

    // Initialise: fetch reviews, wire up search and filter buttons
    function init() {
        fetch('get_reviews.php')
            .then(function (r) {
                if (!r.ok) throw new Error(r.status);
                return r.json();
            })
            .then(function (data) {
                allReviews = Array.isArray(data) ? data : [];
                render(allReviews);
            })
            .catch(function () {
                var container = document.getElementById('reviewsContainer');
                if (container) {
                    container.innerHTML =
                        '<div style="grid-column:1/-1;text-align:center;padding:60px 0;color:#ef4444;">⚠ Failed to load reviews. Please refresh.</div>';
                }
            });

        // Search input handler
        var searchEl = document.getElementById('reviewSearch');
        if (searchEl) {
            searchEl.addEventListener('input', function (e) {
                searchQuery = e.target.value.toLowerCase().trim();
                applyFilters();
            });
        }

        // Genre filter tag click handler (event delegation)
        var filterTags = document.getElementById('filterTags');
        if (filterTags) {
            filterTags.addEventListener('click', function (e) {
                var btn = e.target.closest('.filter-tag');
                if (!btn) return;
                document.querySelectorAll('.filter-tag').forEach(function (b) { b.classList.remove('active'); });
                btn.classList.add('active');
                activeGenre = btn.dataset.genre;
                applyFilters();
            });
        }
    }

    document.readyState === 'loading'
        ? document.addEventListener('DOMContentLoaded', init)
        : init();
})();
