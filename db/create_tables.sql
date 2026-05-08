-- Create tables for OtakuView
-- Run: psql -U postgres -d otakuview_db -f db/create_tables.sql

-- enable pgcrypto for hashing if available
CREATE EXTENSION IF NOT EXISTS pgcrypto;

-- users table (if not present)
CREATE TABLE IF NOT EXISTS users (
  id SERIAL PRIMARY KEY,
  name TEXT NOT NULL,
  email TEXT NOT NULL UNIQUE,
  year_level TEXT,
  major TEXT,
  password TEXT NOT NULL,
  role TEXT NOT NULL DEFAULT 'user',
  created_at TIMESTAMPTZ NOT NULL DEFAULT now()
);

-- reviews table
CREATE TABLE IF NOT EXISTS reviews (
  id SERIAL PRIMARY KEY,
  user_id INTEGER REFERENCES users(id) ON DELETE SET NULL,
  title TEXT NOT NULL,
  content TEXT NOT NULL,
  rating NUMERIC(3,1) CHECK (rating >= 0 AND rating <= 10) DEFAULT 0,
  is_published BOOLEAN NOT NULL DEFAULT FALSE,
  image TEXT,
  genres TEXT[] DEFAULT ARRAY[]::TEXT[],
  created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  updated_at TIMESTAMPTZ
);

CREATE INDEX IF NOT EXISTS idx_users_email ON users(email);
CREATE INDEX IF NOT EXISTS idx_reviews_published ON reviews(is_published);

-- Add an initial admin (change password after running)
INSERT INTO users (name, email, password, role)
SELECT 'Administrator', 'admin@local', crypt('ChangeMeStrongPassword', gen_salt('bf')), 'admin'
WHERE NOT EXISTS (SELECT 1 FROM users WHERE email = 'admin@local');
