-- =============================================================================
-- TripeaGo — Migración 005: Foto de perfil / Avatar personalizado en users
-- Idempotente. Almacena data URI comprimida (JPEG/WebP 256x256 o SVG avatar).
-- =============================================================================

ALTER TABLE users ADD COLUMN IF NOT EXISTS avatar_url TEXT;
