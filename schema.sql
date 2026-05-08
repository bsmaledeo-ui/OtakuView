-- ============================================================
-- OtakuView Database Schema
-- Run this once against your PostgreSQL database:
--      
-- ============================================================

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id          SERIAL PRIMARY KEY,
    name        VARCHAR(255)        NOT NULL,
    email       VARCHAR(255) UNIQUE NOT NULL,
    password    TEXT                NOT NULL,
    role        VARCHAR(50)         NOT NULL DEFAULT 'user',
    year_level  VARCHAR(100),
    major       VARCHAR(100),
    created_at  TIMESTAMPTZ         NOT NULL DEFAULT now(),
    updated_at  TIMESTAMPTZ
);

-- Reviews table
CREATE TABLE IF NOT EXISTS reviews (
    id          SERIAL PRIMARY KEY,
    user_id     INTEGER REFERENCES users(id) ON DELETE SET NULL,
    title       VARCHAR(255)        NOT NULL,
    description TEXT                NOT NULL,
    rating      NUMERIC(4,1)        CHECK (rating >= 0 AND rating <= 10),
    genres      TEXT[],
    image_path  TEXT,
    status      TEXT                NOT NULL DEFAULT 'draft'
                                    CHECK (status IN ('draft','published')),
    created_at  TIMESTAMPTZ         NOT NULL DEFAULT now(),
    updated_at  TIMESTAMPTZ
);

-- Index for faster published-reviews queries
CREATE INDEX IF NOT EXISTS idx_reviews_status     ON reviews(status);
CREATE INDEX IF NOT EXISTS idx_reviews_rating     ON reviews(rating DESC);
CREATE INDEX IF NOT EXISTS idx_reviews_created_at ON reviews(created_at DESC);

-- ============================================================
-- Seed: Create a default admin account
-- Password below is:  admin123   (change it immediately!)
-- ============================================================
INSERT INTO users (name, email, password, role)
VALUES (
    'Admin',
    'admin@otakuview.com',
    '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',  -- password: password
    'admin'
)
ON CONFLICT (email) DO NOTHING;

-- ============================================================
-- Note: The password hash above is bcrypt for "password".
-- To generate your own hash in PHP:
--   echo password_hash('your_password', PASSWORD_DEFAULT);
-- ============================================================
