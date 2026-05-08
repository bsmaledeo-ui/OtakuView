
(function () {

  let allReviews = [];

  function escapeHtml(str) {
    if (str === null || str === undefined) return "";
    return String(str).replace(/[&<>"']/g, function (s) {
      return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[s];
    });
  }

  function getRatingColor(rating) {
    const r = parseFloat(rating) || 0;
    if (r >= 8) return "#22c55e";
    if (r >= 6) return "#f59e0b";
    return "#ef4444";
  }

  function renderReviews(reviews) {
    const container = document.getElementById("reviewsContainer");
    if (!container) return;

    if (!reviews || reviews.length === 0) {
      container.innerHTML =
        '<div class="no-items" style="grid-column:1/-1;text-align:center;padding:60px 0;color:var(--text-secondary);">' +
        '<div style="font-size:48px;margin-bottom:16px;">🎌</div>' +
        "<h3>No reviews found</h3>" +
        '<p style="margin-top:8px;">Try a different search or genre filter.</p>' +
        "</div>";
      return;
    }

    container.innerHTML = reviews
      .map(function (r) {
        const excerpt =
          r.content && r.content.length > 230
            ? r.content.slice(0, 230) + "..."
            : r.content || "";

        const imgSrc =
          r.image && r.image.length ? escapeHtml(r.image) : "poster/default.jpg";

        const genres = Array.isArray(r.genres) ? r.genres : [];
        const genresHtml = genres
          .slice(0, 2)
          .map(function (g) {
            return (
              '<span class="genre ' +
              escapeHtml(g.toLowerCase().replace(/[\s-]/g, "")) +
              '">' +
              escapeHtml(g) +
              "</span>"
            );
          })
          .join("");

        const ratingColor = getRatingColor(r.rating);

        return (
          '<article class="anime-card" data-genres=\'' +
          escapeHtml(JSON.stringify(genres)) +
          "' data-title='" +
          escapeHtml(r.title) +
          "'>" +
          '<div class="anime-image">' +
          '<img src="' +
          imgSrc +
          '" alt="' +
          escapeHtml(r.title) +
          '" loading="lazy">' +
          '<div class="rating-badge" style="background:' +
          ratingColor +
          '">⭐ ' +
          escapeHtml(String(r.rating || "")) +
          "</div>" +
          "</div>" +
          (genresHtml
            ? '<div class="anime-genres">' + genresHtml + "</div>"
            : "") +
          "<h3>" +
          escapeHtml(r.title) +
          "</h3>" +
          "<p>" +
          escapeHtml(excerpt) +
          "</p>" +
          "</article>"
        );
      })
      .join("");
  }

  function applyFilters() {
    const searchEl = document.querySelector(".search-bar");
    const searchTerm = searchEl ? searchEl.value.toLowerCase().trim() : "";

    const activeTag = document.querySelector(".filter-tag.active");
    const activeGenre = activeTag ? activeTag.textContent.trim().toLowerCase() : "all";

    const filtered = allReviews.filter(function (r) {
      // Search match
      const titleMatch = r.title && r.title.toLowerCase().includes(searchTerm);
      const contentMatch = r.content && r.content.toLowerCase().includes(searchTerm);
      const searchMatch = !searchTerm || titleMatch || contentMatch;

      // Genre match
      const genres = Array.isArray(r.genres) ? r.genres : [];
      const genreMatch =
        activeGenre === "all" ||
        genres.some(function (g) {
          return g.toLowerCase() === activeGenre;
        });

      return searchMatch && genreMatch;
    });

    renderReviews(filtered);
  }

  function init() {
    const container = document.getElementById("reviewsContainer");
    if (!container) return;

    // Show loading state
    container.innerHTML =
      '<div style="grid-column:1/-1;text-align:center;padding:60px 0;color:var(--text-secondary);">' +
      '<div style="font-size:32px;margin-bottom:16px;">⏳</div>' +
      "<p>Loading reviews...</p>" +
      "</div>";

    fetch("get_reviews.php")
      .then(function (r) {
        if (!r.ok) throw new Error("HTTP " + r.status);
        return r.json();
      })
      .then(function (data) {
        allReviews = Array.isArray(data) ? data : [];
        renderReviews(allReviews);

        // Attach search listener
        const searchEl = document.querySelector(".search-bar");
        if (searchEl) {
          searchEl.addEventListener("input", applyFilters);
        }

        // Attach filter tag listeners
        document.querySelectorAll(".filter-tag").forEach(function (btn) {
          btn.addEventListener("click", function () {
            document
              .querySelectorAll(".filter-tag")
              .forEach(function (b) {
                b.classList.remove("active");
              });
            btn.classList.add("active");
            applyFilters();
          });
        });
      })
      .catch(function (err) {
        console.error("Failed to load reviews:", err);
        container.innerHTML =
          '<div class="no-items" style="grid-column:1/-1;text-align:center;padding:60px 0;color:#ef4444;">' +
          "<p>⚠ Failed to load reviews. Please refresh the page.</p>" +
          "</div>";
      });
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init);
  } else {
    init();
  }
})();
