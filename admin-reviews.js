// ============================================================
// OtakuView — Admin Reviews JS  (admin-reviews.js)
// Handles: load reviews, add, edit, delete, stats, search/filter
// ============================================================

// ── Toast Notification System ────────────────────────────────
class ToastManager {
  constructor() {
    this.container = null;
    this._createContainer();
  }

  // Create the fixed toast container once
  _createContainer() {
    this.container = document.createElement('div');
    this.container.className = 'toast-container';
    document.body.appendChild(this.container);
  }

  // Show a toast with a given type and auto-dismiss duration
  show(message, type = 'success', duration = 3500) {
    const toast = document.createElement('div');
    toast.className = 'toast ' + type;

    const iconMap = { success: '✓', error: '✕', warning: '⚠' };
    toast.innerHTML =
      '<span class="toast-icon">' + (iconMap[type] || 'ℹ') + '</span>' +
      '<span class="toast-message">' + escapeHtml(message) + '</span>' +
      '<span class="toast-close" title="Dismiss">×</span>';

    toast.querySelector('.toast-close').addEventListener('click', function () {
      toast.remove();
    });

    this.container.appendChild(toast);
    if (duration) setTimeout(function () { toast.remove(); }, duration);
    return toast;
  }

  success(msg) { return this.show(msg, 'success'); }
  error(msg)   { return this.show(msg, 'error', 6000); }
  warning(msg) { return this.show(msg, 'warning'); }
}

// Global toast instance
var toast = new ToastManager();

// ── Admin Dashboard Manager ───────────────────────────────────
class AdminDashboard {
  constructor() {
    this.reviews         = [];
    this.filteredReviews = [];
    this.currentFilter   = 'all';
    this.searchQuery     = '';
    this._init();
  }

  _init() {
    this._cacheElements();
    this._attachEventListeners();
    this.loadReviews();
  }

  // Cache frequently used DOM elements
  _cacheElements() {
    this.container         = document.getElementById('adminReviewsContainer');
    this.addForm           = document.getElementById('addReviewForm');
    this.editModalBackdrop = document.getElementById('editModalBackdrop');
    this.editForm          = document.getElementById('editReviewForm');
    this.searchInput       = document.getElementById('searchInput');
    this.filterBadges      = document.querySelectorAll('.filter-badge');
    this.statsCards = {
      total:     document.getElementById('totalReviews'),
      published: document.getElementById('publishedReviews'),
      drafts:    document.getElementById('draftReviews'),
      avgRating: document.getElementById('avgRating'),
    };
  }

  // Attach all event listeners
  _attachEventListeners() {
    // Add form: intercept submit, use AJAX so page does not navigate away
    if (this.addForm) {
      this.addForm.removeAttribute('action');
      this.addForm.addEventListener('submit', (e) => this._handleAddReview(e));
    }

    // Edit form: same AJAX treatment
    if (this.editForm) {
      this.editForm.removeAttribute('action');
      this.editForm.addEventListener('submit', (e) => this._handleEditReview(e));
    }

    // Cancel button closes the edit modal
    var cancelBtn = document.getElementById('editCancel');
    if (cancelBtn) {
      cancelBtn.addEventListener('click', () => this._closeEditModal());
    }

    // Clicking the backdrop outside the modal closes it
    if (this.editModalBackdrop) {
      this.editModalBackdrop.addEventListener('click', (e) => {
        if (e.target === this.editModalBackdrop) this._closeEditModal();
      });
    }

    // Escape key closes the modal
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') this._closeEditModal();
    });

    // Live search filter
    if (this.searchInput) {
      this.searchInput.addEventListener('input', (e) => {
        this.searchQuery = e.target.value.toLowerCase().trim();
        this._applyFilters();
      });
    }

    // Status filter badges (All / Published / Draft)
    this.filterBadges.forEach((badge) => {
      badge.addEventListener('click', (e) => {
        this.filterBadges.forEach((b) => b.classList.remove('active'));
        e.currentTarget.classList.add('active');
        this.currentFilter = e.currentTarget.dataset.filter;
        this._applyFilters();
      });
    });

    // Image preview for the add form
    var addImageInput = document.getElementById('add_image');
    var addPreview    = document.getElementById('addImagePreview');
    if (addImageInput && addPreview) {
      addImageInput.addEventListener('change', function (e) {
        var file = e.target.files && e.target.files[0];
        if (file) {
          addPreview.src = URL.createObjectURL(file);
          addPreview.style.display = 'block';
        } else {
          addPreview.style.display = 'none';
        }
      });
    }

    // Image preview for the edit form
    var editImageInput = document.getElementById('edit_image');
    var editPreview    = document.getElementById('editImagePreview');
    if (editImageInput && editPreview) {
      editImageInput.addEventListener('change', function (e) {
        var file = e.target.files && e.target.files[0];
        if (file) {
          editPreview.src = URL.createObjectURL(file);
          editPreview.style.display = 'block';
        }
      });
    }
  }

  // Close and reset the edit modal
  _closeEditModal() {
    if (this.editModalBackdrop) this.editModalBackdrop.classList.remove('active');
    if (this.editForm) this.editForm.reset();
    var ep = document.getElementById('editImagePreview');
    if (ep) ep.style.display = 'none';
  }

  // ── Load all reviews from the admin API endpoint ──────────
  loadReviews() {
    if (this.container) {
      this.container.innerHTML =
        '<tr><td colspan="6">' +
        '<div class="no-reviews-state">' +
        '<div class="no-reviews-state-icon">⏳</div>' +
        '<p>Loading reviews...</p>' +
        '</div></td></tr>';
    }

    fetch('get_reviews_admin.php', { credentials: 'same-origin' })
      .then((r) => {
        if (!r.ok) throw new Error('HTTP ' + r.status);
        return r.json();
      })
      .then((data) => {
        if (data && data.error) throw new Error(data.error);
        this.reviews = Array.isArray(data) ? data : [];
        this._applyFilters();
        this._updateStats();
      })
      .catch((err) => {
        console.error('loadReviews error:', err);
        toast.error('Failed to load reviews: ' + err.message);
        this._renderNoReviews('Could not fetch reviews. Check your session.');
      });
  }

  // ── Apply current search query and status filter ──────────
  _applyFilters() {
    this.filteredReviews = this.reviews.filter((review) => {
      var matchesStatus =
        this.currentFilter === 'all' ||
        (this.currentFilter === 'published' &&  review.is_published) ||
        (this.currentFilter === 'draft'     && !review.is_published);

      var matchesSearch =
        !this.searchQuery ||
        (review.title || '').toLowerCase().includes(this.searchQuery);

      return matchesStatus && matchesSearch;
    });
    this._renderTable();
  }

  // ── Update the stats cards at the top of the dashboard ────
  _updateStats() {
    var total     = this.reviews.length;
    var published = this.reviews.filter((r) => r.is_published).length;
    var drafts    = total - published;
    var avgRating = total > 0
      ? (this.reviews.reduce((s, r) => s + (parseFloat(r.rating) || 0), 0) / total).toFixed(1)
      : '0.0';

    if (this.statsCards.total)     this.statsCards.total.textContent     = total;
    if (this.statsCards.published) this.statsCards.published.textContent = published;
    if (this.statsCards.drafts)    this.statsCards.drafts.textContent    = drafts;
    if (this.statsCards.avgRating) this.statsCards.avgRating.textContent = avgRating;
  }

  // ── Render the reviews table rows ─────────────────────────
  _renderTable() {
    if (!this.container) return;
    if (this.filteredReviews.length === 0) { this._renderNoReviews(); return; }

    this.container.innerHTML = this.filteredReviews.map((review) => {
      var genres     = this._parseGenres(review.genres);
      var genresHtml = genres.length
        ? genres.slice(0, 2).map((g) => '<div class="genre-pill">' + escapeHtml(g) + '</div>').join('')
        : '<div class="genre-none">—</div>';

      var rClass     = this._getRatingClass(review.rating);
      var ratingHtml = review.rating
        ? '<span class="rating-star">★</span> <span class="' + rClass + '">' + review.rating + '</span>'
        : '—';

      var statusBadge = review.is_published
        ? '<span class="status-badge status-published">Published</span>'
        : '<span class="status-badge status-draft">Draft</span>';

      var thumbHtml = review.image
        ? '<img src="' + escapeHtml(review.image) + '" alt="Cover" class="table-thumb">'
        : '<div class="table-thumb placeholder">🖼️</div>';

      return (
        '<tr data-id="' + review.id + '">' +
        '<td class="thumb-cell">' + thumbHtml + '</td>' +
        '<td class="title-cell" title="' + escapeHtml(review.title) + '">' + escapeHtml(review.title) + '</td>' +
        '<td class="rating-cell">' + ratingHtml + '</td>' +
        '<td><div class="genres-list">' + genresHtml + '</div></td>' +
        '<td>' + statusBadge + '</td>' +
        '<td>' +
          '<div class="table-actions">' +
            '<button class="action-btn edit-btn"   data-id="' + review.id + '">✏️ Edit</button>' +
            '<button class="action-btn delete-btn" data-id="' + review.id + '">🗑️ Delete</button>' +
            '<a class="action-btn view-btn" href="review.php?id=' + review.id + '" target="_blank">👁 View</a>' +
          '</div>' +
        '</td>' +
        '</tr>'
      );
    }).join('');

    // Attach edit and delete handlers after rendering
    this.container.querySelectorAll('.edit-btn').forEach((btn) =>
      btn.addEventListener('click', (e) => this._handleEdit(e.currentTarget.dataset.id))
    );
    this.container.querySelectorAll('.delete-btn').forEach((btn) =>
      btn.addEventListener('click', (e) => this._handleDelete(e.currentTarget.dataset.id))
    );
  }

  // ── Show empty/no-results state ───────────────────────────
  _renderNoReviews(msg) {
    msg = msg || 'No reviews match your search.';
    if (!this.container) return;
    this.container.innerHTML =
      '<tr><td colspan="6">' +
      '<div class="no-reviews-state">' +
      '<div class="no-reviews-state-icon">📝</div>' +
      '<h3>No reviews yet</h3>' +
      '<p>' + escapeHtml(msg) + '</p>' +
      '</div></td></tr>';
  }

  // Return a CSS class based on the numeric rating value
  _getRatingClass(rating) {
    var n = parseFloat(rating) || 0;
    if (n >= 8) return 'rating-high';
    if (n >= 5) return 'rating-mid';
    return 'rating-low';
  }

  // Parse PostgreSQL TEXT[] genres string or array into a JS array
  _parseGenres(genresData) {
    if (!genresData) return [];
    if (Array.isArray(genresData)) return genresData;
    if (typeof genresData === 'string') {
      var cleaned = genresData.replace(/^\{|\}$/g, '');
      return cleaned ? cleaned.split(',').map((g) => g.trim().replace(/^"|"$/g, '')) : [];
    }
    return [];
  }

  // ── ADD REVIEW (AJAX — stays on admin page) ───────────────
  _handleAddReview(e) {
    e.preventDefault(); // Prevent full page navigation

    var fd  = new FormData(this.addForm);
    if (!fd.get('csrf_token')) fd.append('csrf_token', window.csrfToken);

    var btn  = this.addForm.querySelector('button[type="submit"]');
    var orig = btn ? btn.textContent : '';
    if (btn) { btn.disabled = true; btn.textContent = '⏳ Adding...'; }

    fetch('add_review.php', { method: 'POST', body: fd, credentials: 'same-origin' })
      .then((r) => r.json())
      .then((res) => {
        if (res.success) {
          this.addForm.reset();
          var preview = document.getElementById('addImagePreview');
          if (preview) preview.style.display = 'none';
          this.loadReviews();
          toast.success('✓ Review added successfully!');
          // Scroll the table into view so the admin sees the new entry
          if (this.container) {
            var section = this.container.closest('section');
            if (section) section.scrollIntoView({ behavior: 'smooth' });
          }
        } else {
          toast.error('✕ ' + (res.message || res.error || 'Failed to add review'));
        }
      })
      .catch((err) => {
        console.error(err);
        toast.error('✕ Network error. Please try again.');
      })
      .finally(() => {
        if (btn) { btn.disabled = false; btn.textContent = orig; }
      });
  }

  // ── EDIT: fetch single review and populate the modal ──────
  _handleEdit(id) {
    fetch('get_review_single.php?id=' + id, { credentials: 'same-origin' })
      .then((r) => r.json())
      .then((data) => {
        if (data && !data.error) {
          this._populateEditForm(data);
          if (this.editModalBackdrop) this.editModalBackdrop.classList.add('active');
        } else {
          toast.error('Failed to load review: ' + (data.error || 'unknown error'));
        }
      })
      .catch((err) => {
        console.error(err);
        toast.error('Failed to fetch review');
      });
  }

  // Populate the edit modal fields from the fetched review data
  _populateEditForm(data) {
    document.getElementById('edit_id').value      = data.id    || '';
    document.getElementById('edit_title').value   = data.title || '';
    document.getElementById('edit_rating').value  = data.rating || '';
    document.getElementById('edit_content').value = data.content || '';
    document.getElementById('edit_is_published').checked = !!data.is_published;
    document.getElementById('edit_csrf').value    = window.csrfToken;

    var editPreview = document.getElementById('editImagePreview');
    if (editPreview) {
      if (data.image) {
        editPreview.src = data.image;
        editPreview.style.display = 'block';
      } else {
        editPreview.style.display = 'none';
      }
    }

    var genres = this._parseGenres(data.genres);
    document.querySelectorAll('#editReviewForm input[name="genres[]"]').forEach((cb) => {
      cb.checked = genres.map((g) => g.toLowerCase()).includes(cb.value.toLowerCase());
    });
  }

  // ── EDIT SUBMIT (AJAX — stays on admin page) ──────────────
  _handleEditReview(e) {
    e.preventDefault(); // Prevent full page navigation

    var fd = new FormData(this.editForm);
    if (!fd.get('csrf_token')) fd.append('csrf_token', window.csrfToken);

    var btn  = this.editForm.querySelector('button[type="submit"]');
    var orig = btn ? btn.textContent : '';
    if (btn) { btn.disabled = true; btn.textContent = '⏳ Saving...'; }

    fetch('edit_review.php', { method: 'POST', body: fd, credentials: 'same-origin' })
      .then((r) => r.json())
      .then((res) => {
        if (res.success) {
          this._closeEditModal();
          this.loadReviews();
          toast.success('✓ Review updated successfully!');
        } else {
          toast.error('✕ ' + (res.message || res.error || 'Failed to save review'));
        }
      })
      .catch((err) => {
        console.error(err);
        toast.error('✕ Network error. Please try again.');
      })
      .finally(() => {
        if (btn) { btn.disabled = false; btn.textContent = orig; }
      });
  }

  // ── DELETE: confirm then POST to delete_review.php ────────
  _handleDelete(id) {
    var review = this.reviews.find((r) => String(r.id) === String(id));
    var title  = review ? review.title : 'this review';

    // Require explicit confirmation before deleting
    if (!confirm('Delete "' + title + '"?\n\nThis cannot be undone.')) return;

    fetch('delete_review.php', {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ id: id, csrf_token: window.csrfToken }),
    })
      .then((r) => r.json())
      .then((res) => {
        if (res.success) {
          this.loadReviews(); // Refresh table after deletion
          toast.success('✓ "' + title + '" deleted.');
        } else {
          toast.error('✕ ' + (res.error || 'Delete failed'));
        }
      })
      .catch((err) => {
        console.error(err);
        toast.error('✕ Network error during delete.');
      });
  }
}

// ── Helpers ───────────────────────────────────────────────────

// Safely escape a string for HTML output to prevent XSS
function escapeHtml(str) {
  if (str == null) return '';
  return String(str).replace(/[&<>"']/g, function (s) {
    return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[s];
  });
}

// ── Bootstrap ─────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', function () {
  new AdminDashboard();
});
