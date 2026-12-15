import { pool } from './pool.js';

export async function ensureSessionSchema() {
  try {
    const check = await pool.query(
      `SELECT 1 AS ok
       FROM information_schema.columns
       WHERE table_schema = 'public'
         AND table_name = 'users'
         AND column_name = 'active_session_id'
       LIMIT 1`
    );
    if (check.rows.length > 0) {
      return true;
    }

    const statements = [
      'ALTER TABLE users ADD COLUMN IF NOT EXISTS active_session_id VARCHAR(64)',
      'ALTER TABLE users ADD COLUMN IF NOT EXISTS active_session_started_at TIMESTAMPTZ',
      'ALTER TABLE users ADD COLUMN IF NOT EXISTS active_session_expires_at TIMESTAMPTZ',
      'ALTER TABLE users ADD COLUMN IF NOT EXISTS active_session_ip VARCHAR(64)',
      'ALTER TABLE users ADD COLUMN IF NOT EXISTS active_session_user_agent VARCHAR(255)',
      'CREATE INDEX IF NOT EXISTS idx_users_active_session ON users (id, active_session_id) WHERE active_session_id IS NOT NULL',
    ];

    for (const sql of statements) {
      await pool.query(sql);
    }

    console.log('[SessionSchema] Columnas de sesión única activa verificadas/creadas en users.');
    return true;
  } catch (err) {
    console.warn('[SessionSchema] No se pudo verificar/crear columnas de sesión única:', err.message);
    return false;
  }
}
