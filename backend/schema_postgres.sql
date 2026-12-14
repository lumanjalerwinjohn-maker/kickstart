-- ============================================================================
-- MSU-ZS Football Academy (Kickstart) - PostgreSQL Schema
-- Compatible with PostgreSQL 14+ (Local, Render, Railway, Supabase, Neon)
-- ============================================================================

CREATE TABLE IF NOT EXISTS users (
    id SERIAL PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    position VARCHAR(50) DEFAULT 'Midfielder',
    preferred_foot VARCHAR(20) DEFAULT 'Right',
    jersey_number INTEGER DEFAULT 10,
    avatar VARCHAR(10) DEFAULT 'M',
    profile_picture VARCHAR(255) DEFAULT NULL,
    avatar_data TEXT DEFAULT NULL,
    bio TEXT DEFAULT NULL,
    age INTEGER DEFAULT NULL,
    height_cm NUMERIC(5,2) DEFAULT NULL,
    weight_kg NUMERIC(5,2) DEFAULT NULL,
    bmi NUMERIC(4,1) DEFAULT NULL,
    has_medical_condition VARCHAR(10) DEFAULT NULL,
    medical_notes TEXT DEFAULT NULL,
    medical_severity VARCHAR(20) DEFAULT NULL,
    coach_id INTEGER DEFAULT NULL,
    phone VARCHAR(50) DEFAULT NULL,
    address VARCHAR(255) DEFAULT NULL,
    last_seen TIMESTAMP DEFAULT NULL,
    xp INTEGER DEFAULT 450,
    streak_days INTEGER DEFAULT 5,
    level_name VARCHAR(60) DEFAULT 'Level 1: First Touches',
    role VARCHAR(20) NOT NULL DEFAULT 'player' CHECK (role IN ('player', 'coach', 'admin')),
    unlocked_tier VARCHAR(30) NOT NULL DEFAULT 'Easy',
    oauth_provider VARCHAR(30) DEFAULT NULL,
    oauth_id VARCHAR(100) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS mobile_api_tokens (
    id SERIAL PRIMARY KEY,
    user_id INTEGER NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expires_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_mobile_token_user ON mobile_api_tokens (user_id);
CREATE INDEX IF NOT EXISTS idx_mobile_token_expiry ON mobile_api_tokens (expires_at);

CREATE TABLE IF NOT EXISTS password_resets (
    id SERIAL PRIMARY KEY,
    user_id INTEGER NOT NULL,
    email VARCHAR(255) NOT NULL,
    token_hash CHAR(64) NOT NULL,
    expires_at TIMESTAMP NOT NULL,
    used_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_password_resets_token_hash ON password_resets (token_hash);
CREATE INDEX IF NOT EXISTS idx_password_resets_user_id ON password_resets (user_id);
CREATE INDEX IF NOT EXISTS idx_password_resets_expires_at ON password_resets (expires_at);

CREATE TABLE IF NOT EXISTS lessons (
    id SERIAL PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    category VARCHAR(50) NOT NULL,
    difficulty VARCHAR(30) NOT NULL,
    description TEXT NOT NULL,
    video_id VARCHAR(50) DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS progress (
    id SERIAL PRIMARY KEY,
    user_id INTEGER NOT NULL,
    lesson_id INTEGER NOT NULL,
    status VARCHAR(30) DEFAULT 'Completed',
    completed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_progress_user_lesson ON progress (user_id, lesson_id);

CREATE TABLE IF NOT EXISTS drills (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    category VARCHAR(50) NOT NULL,
    difficulty VARCHAR(30) NOT NULL,
    time_est VARCHAR(30) NOT NULL,
    reps VARCHAR(50) NOT NULL,
    equipment VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    tips TEXT NOT NULL,
    video_id VARCHAR(100) DEFAULT '',
    image_url VARCHAR(255) NOT NULL
);

CREATE TABLE IF NOT EXISTS level_requests (
    id SERIAL PRIMARY KEY,
    user_id INTEGER NOT NULL,
    requested_level VARCHAR(60) NOT NULL,
    evidence_file VARCHAR(255) DEFAULT NULL,
    evidence_type VARCHAR(10) DEFAULT 'image' CHECK (evidence_type IN ('image', 'video')),
    player_note TEXT DEFAULT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'approved', 'rejected')),
    coach_feedback TEXT DEFAULT NULL,
    reviewed_by INTEGER DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    reviewed_at TIMESTAMP NULL DEFAULT NULL
);

CREATE TABLE IF NOT EXISTS tactics (
    id SERIAL PRIMARY KEY,
    coach_id INTEGER NOT NULL,
    title VARCHAR(150) NOT NULL,
    formation VARCHAR(50) DEFAULT '4-3-3',
    notes TEXT DEFAULT NULL,
    tactics_data TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS messages (
    id SERIAL PRIMARY KEY,
    sender_id INTEGER NOT NULL,
    receiver_id INTEGER NOT NULL,
    message TEXT NOT NULL,
    is_read SMALLINT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_messages_sender ON messages (sender_id);
CREATE INDEX IF NOT EXISTS idx_messages_receiver ON messages (receiver_id);
CREATE INDEX IF NOT EXISTS idx_messages_created ON messages (created_at);

CREATE TABLE IF NOT EXISTS chat_groups (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description VARCHAR(255) DEFAULT '',
    avatar_emoji VARCHAR(20) DEFAULT '⚽',
    created_by INTEGER NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS chat_group_members (
    id SERIAL PRIMARY KEY,
    group_id INTEGER NOT NULL,
    user_id INTEGER NOT NULL,
    joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT unique_group_user UNIQUE (group_id, user_id)
);
CREATE INDEX IF NOT EXISTS idx_user_groups ON chat_group_members (user_id);
CREATE INDEX IF NOT EXISTS idx_group_members ON chat_group_members (group_id);

CREATE TABLE IF NOT EXISTS chat_group_messages (
    id SERIAL PRIMARY KEY,
    group_id INTEGER NOT NULL,
    sender_id INTEGER NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_group_msg ON chat_group_messages (group_id, id);
CREATE INDEX IF NOT EXISTS idx_sender_msg ON chat_group_messages (sender_id);

CREATE TABLE IF NOT EXISTS notifications (
    id SERIAL PRIMARY KEY,
    user_id INTEGER NOT NULL,
    type VARCHAR(50) NOT NULL DEFAULT 'general',
    title VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    link VARCHAR(255) DEFAULT '',
    related_id INTEGER DEFAULT NULL,
    is_read SMALLINT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_notif_user_read ON notifications (user_id, is_read);
CREATE INDEX IF NOT EXISTS idx_notif_related ON notifications (type, related_id);
