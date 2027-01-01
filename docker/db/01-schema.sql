-- AssetFix AI — PostgreSQL 16 Database Schema
-- Kryteria: 10 (PostgreSQL), 11 (Złożoność bazy), 23 (Role), 26 (Referencje / ON DELETE)

CREATE EXTENSION IF NOT EXISTS pgcrypto;
CREATE EXTENSION IF NOT EXISTS btree_gist;

-- ============================================================================
-- 1. TYPY WYLICZENIOWE (ENUM)
-- ============================================================================

CREATE TYPE ticket_priority AS ENUM ('LOW', 'MEDIUM', 'HIGH', 'CRITICAL');
CREATE TYPE ticket_status AS ENUM ('OPEN', 'IN_PROGRESS', 'RESOLVED', 'CLOSED');
CREATE TYPE asset_status AS ENUM ('OPERATIONAL', 'IN_REPAIR', 'OUT_OF_SERVICE');
CREATE TYPE reminder_status AS ENUM ('SENT', 'FAILED');
CREATE TYPE account_status AS ENUM ('PENDING', 'ACTIVE', 'REJECTED', 'BLOCKED');
CREATE TYPE asset_approval_status AS ENUM ('PENDING', 'APPROVED', 'REJECTED');

-- ============================================================================
-- 2. TABELE SŁOWNIKOWE I UŻYTKOWNICY
-- ============================================================================

CREATE TABLE roles (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    name VARCHAR(32) NOT NULL UNIQUE,
    description VARCHAR(255) NULL,
    CONSTRAINT roles_name_check CHECK (name IN ('ADMIN', 'TECHNICIAN', 'REPORTER'))
);

CREATE TABLE users (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    role_id BIGINT NOT NULL REFERENCES roles(id) ON DELETE RESTRICT,
    client_id BIGINT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    first_name VARCHAR(80) NOT NULL,
    last_name VARCHAR(80) NOT NULL,
    employee_code VARCHAR(32) NULL UNIQUE,
    phone VARCHAR(32) NULL,
    base_location VARCHAR(120) NULL,
    base_latitude NUMERIC(9, 6) NULL,
    base_longitude NUMERIC(9, 6) NULL,
    last_latitude NUMERIC(9, 6) NULL,
    last_longitude NUMERIC(9, 6) NULL,
    last_seen_at TIMESTAMPTZ NULL,
    company_name VARCHAR(150) NULL,
    avatar_path VARCHAR(255) NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    account_status account_status NOT NULL DEFAULT 'PENDING',
    rejection_reason TEXT NULL,
    requested_role VARCHAR(32) NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT users_requested_role_check
        CHECK (requested_role IS NULL OR requested_role IN ('ADMIN', 'TECHNICIAN', 'REPORTER')),
    CONSTRAINT users_base_latitude_check
        CHECK (base_latitude IS NULL OR (base_latitude >= -90 AND base_latitude <= 90)),
    CONSTRAINT users_base_longitude_check
        CHECK (base_longitude IS NULL OR (base_longitude >= -180 AND base_longitude <= 180)),
    CONSTRAINT users_base_coordinates_pair_check
        CHECK ((base_latitude IS NULL) = (base_longitude IS NULL)),
    CONSTRAINT users_last_latitude_check
        CHECK (last_latitude IS NULL OR (last_latitude >= -90 AND last_latitude <= 90)),
    CONSTRAINT users_last_longitude_check
        CHECK (last_longitude IS NULL OR (last_longitude >= -180 AND last_longitude <= 180)),
    CONSTRAINT users_last_presence_pair_check
        CHECK ((last_latitude IS NULL) = (last_longitude IS NULL))
);

CREATE TABLE password_reset_tokens (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    user_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    token_hash VARCHAR(64) NOT NULL UNIQUE,
    expires_at TIMESTAMPTZ NOT NULL,
    used_at TIMESTAMPTZ NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================================
-- 3. KLIENCI I PARK MASZYNOWY (EAM)
-- ============================================================================

CREATE TABLE clients (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    address VARCHAR(200) NOT NULL,
    city VARCHAR(100) NOT NULL,
    contact_email VARCHAR(150) NULL,
    contact_phone VARCHAR(32) NULL,
    latitude NUMERIC(9, 6) NULL,
    longitude NUMERIC(9, 6) NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

ALTER TABLE users
    ADD CONSTRAINT fk_users_client_id
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE RESTRICT;

CREATE TABLE asset_categories (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description VARCHAR(255) NULL
);

CREATE TABLE assets (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    client_id BIGINT NOT NULL REFERENCES clients(id) ON DELETE RESTRICT,
    category_id BIGINT NOT NULL REFERENCES asset_categories(id) ON DELETE RESTRICT,
    assigned_technician_id BIGINT NULL REFERENCES users(id) ON DELETE SET NULL,
    name VARCHAR(150) NOT NULL,
    serial_number VARCHAR(64) NOT NULL UNIQUE,
    status asset_status NOT NULL DEFAULT 'OPERATIONAL',
    approval_status asset_approval_status NOT NULL DEFAULT 'PENDING',
    manufacturer VARCHAR(120) NULL,
    model VARCHAR(120) NULL,
    production_year SMALLINT NULL,
    udt_number VARCHAR(64) NULL,
    location_details VARCHAR(255) NULL,
    last_inspection_at DATE NULL,
    next_inspection_at DATE NULL,
    udt_valid_until DATE NULL,
    operating_hours INTEGER NOT NULL DEFAULT 0,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT assets_production_year_check
        CHECK (production_year IS NULL OR (production_year >= 1950 AND production_year <= 2100)),
    CONSTRAINT assets_operating_hours_check
        CHECK (operating_hours >= 0)
);

-- ============================================================================
-- 4. ZGŁOSZENIA AWARII (TICKETS), HISTORIA I ZAŁĄCZNIKI
-- ============================================================================

CREATE TABLE tickets (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    asset_id BIGINT NOT NULL REFERENCES assets(id) ON DELETE RESTRICT,
    reported_by BIGINT NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
    assigned_to BIGINT NULL REFERENCES users(id) ON DELETE SET NULL,
    title VARCHAR(180) NOT NULL,
    description TEXT NOT NULL,
    priority ticket_priority NOT NULL DEFAULT 'MEDIUM',
    status ticket_status NOT NULL DEFAULT 'OPEN',
    ai_suggestion TEXT NULL,
    scheduled_for TIMESTAMPTZ NULL,
    visit_duration_minutes INTEGER NOT NULL DEFAULT 120,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    closed_at TIMESTAMPTZ NULL,
    CONSTRAINT tickets_closed_at_check
        CHECK (closed_at IS NULL OR status = 'CLOSED'),
    CONSTRAINT tickets_visit_duration_minutes_check
        CHECK (visit_duration_minutes > 0)
);

ALTER TABLE tickets
    ADD CONSTRAINT tickets_technician_visit_no_overlap
    EXCLUDE USING gist (
        assigned_to WITH =,
        tsrange(
            scheduled_for AT TIME ZONE 'UTC',
            (scheduled_for AT TIME ZONE 'UTC') + visit_duration_minutes * INTERVAL '1 minute',
            '[]'
        ) WITH &&
    )
    WHERE (
        assigned_to IS NOT NULL
        AND scheduled_for IS NOT NULL
        AND status IN ('OPEN', 'IN_PROGRESS')
    );

CREATE TABLE ticket_history (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    ticket_id BIGINT NOT NULL REFERENCES tickets(id) ON DELETE CASCADE,
    changed_by BIGINT NULL REFERENCES users(id) ON DELETE SET NULL,
    old_status ticket_status NULL,
    new_status ticket_status NOT NULL,
    note TEXT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE ticket_photos (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    ticket_id BIGINT NOT NULL REFERENCES tickets(id) ON DELETE CASCADE,
    uploaded_by BIGINT NULL REFERENCES users(id) ON DELETE SET NULL,
    file_path VARCHAR(255) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    mime_type VARCHAR(64) NOT NULL,
    size_bytes INTEGER NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT ticket_photos_size_check CHECK (size_bytes > 0)
);

CREATE TABLE ticket_interests (
    ticket_id BIGINT NOT NULL REFERENCES tickets(id) ON DELETE CASCADE,
    user_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT ticket_interests_pk PRIMARY KEY (ticket_id, user_id)
);

CREATE TABLE ticket_priority_history (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    ticket_id BIGINT NOT NULL REFERENCES tickets(id) ON DELETE CASCADE,
    changed_by BIGINT NULL REFERENCES users(id) ON DELETE SET NULL,
    old_priority ticket_priority NOT NULL,
    new_priority ticket_priority NOT NULL,
    note VARCHAR(200) NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT ticket_priority_history_note_check CHECK (BTRIM(note) <> ''),
    CONSTRAINT ticket_priority_history_change_check CHECK (old_priority <> new_priority)
);

CREATE TABLE ai_suggestions (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    ticket_id BIGINT NOT NULL REFERENCES tickets(id) ON DELETE CASCADE,
    asked_by BIGINT NULL REFERENCES users(id) ON DELETE SET NULL,
    cause TEXT NOT NULL,
    checks TEXT NOT NULL,
    parts TEXT NOT NULL,
    similar_ticket_ids BIGINT[] NOT NULL DEFAULT '{}',
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================================
-- 5. LOGI PRZYPOMNIEŃ CRON (PRZEGLĄDY OKRESOWE / UDT)
-- ============================================================================

CREATE TABLE reminder_logs (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    asset_id BIGINT NOT NULL REFERENCES assets(id) ON DELETE CASCADE,
    reminder_for_date DATE NOT NULL,
    recipient_email VARCHAR(150) NOT NULL,
    status reminder_status NOT NULL,
    error_message TEXT NULL,
    sent_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT reminder_logs_unique_asset_date_recipient UNIQUE (asset_id, reminder_for_date, recipient_email)
);

CREATE TABLE certificate_types (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    name VARCHAR(150) NOT NULL UNIQUE,
    issuer VARCHAR(150) NOT NULL,
    description TEXT NULL
);

CREATE TABLE user_certificates (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    user_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    certificate_type_id BIGINT NOT NULL REFERENCES certificate_types(id) ON DELETE RESTRICT,
    certificate_number VARCHAR(80) NOT NULL,
    issued_on DATE NULL,
    valid_until DATE NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT user_certificates_unique_assignment UNIQUE (user_id, certificate_type_id, certificate_number),
    CONSTRAINT user_certificates_dates_check
        CHECK (valid_until IS NULL OR issued_on IS NULL OR valid_until >= issued_on)
);

CREATE TABLE login_attempts (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    email VARCHAR(150) NOT NULL,
    ip VARCHAR(45) NOT NULL,
    attempted_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    success BOOLEAN NOT NULL DEFAULT FALSE
);

-- ============================================================================
-- 6. INDEKSY WYDAJNOŚCIOWE
-- ============================================================================

CREATE INDEX idx_users_role_id ON users (role_id);
CREATE INDEX idx_users_client_id ON users (client_id);
CREATE INDEX idx_users_account_status ON users (account_status);
CREATE INDEX idx_assets_client_id ON assets (client_id);
CREATE INDEX idx_assets_category_id ON assets (category_id);
CREATE INDEX idx_assets_assigned_technician_id ON assets (assigned_technician_id);
CREATE INDEX idx_assets_next_inspection_at ON assets (next_inspection_at);
CREATE INDEX idx_assets_status ON assets (status);
CREATE INDEX idx_assets_approval_status ON assets (approval_status);

CREATE INDEX idx_tickets_asset_id ON tickets (asset_id);
CREATE INDEX idx_tickets_reported_by ON tickets (reported_by);
CREATE INDEX idx_tickets_assigned_to ON tickets (assigned_to);
CREATE INDEX idx_tickets_status ON tickets (status);
CREATE INDEX idx_tickets_priority ON tickets (priority);
CREATE INDEX idx_tickets_created_at ON tickets (created_at DESC);

CREATE INDEX idx_ticket_history_ticket_id ON ticket_history (ticket_id, created_at DESC);
CREATE INDEX idx_ticket_priority_history_ticket_id ON ticket_priority_history (ticket_id, created_at DESC);
CREATE INDEX idx_ticket_photos_ticket_id ON ticket_photos (ticket_id);
CREATE INDEX idx_ai_suggestions_ticket_id ON ai_suggestions (ticket_id, created_at DESC);
CREATE INDEX idx_login_attempts_lookup ON login_attempts (email, ip, success, attempted_at DESC);
CREATE INDEX idx_password_reset_tokens_user_id ON password_reset_tokens (user_id);
CREATE INDEX idx_user_certificates_user_id ON user_certificates (user_id);
CREATE INDEX idx_user_certificates_type_id ON user_certificates (certificate_type_id);
