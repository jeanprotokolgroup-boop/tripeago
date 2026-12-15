-- =============================================================================
-- TripeaGo — Migración 006: Control de Sesión Única Activa por Usuario (Correo + Rol)
-- Idempotente. Permite una sola sesión activa por usuario y revocación inmediata.
-- =============================================================================

ALTER TABLE users ADD COLUMN IF NOT EXISTS active_session_id VARCHAR(64);
ALTER TABLE users ADD COLUMN IF NOT EXISTS active_session_started_at TIMESTAMPTZ;
ALTER TABLE users ADD COLUMN IF NOT EXISTS active_session_expires_at TIMESTAMPTZ;
ALTER TABLE users ADD COLUMN IF NOT EXISTS active_session_ip VARCHAR(64);
ALTER TABLE users ADD COLUMN IF NOT EXISTS active_session_user_agent VARCHAR(255);

CREATE INDEX IF NOT EXISTS idx_users_active_session
    ON users (id, active_session_id)
    WHERE active_session_id IS NOT NULL;
