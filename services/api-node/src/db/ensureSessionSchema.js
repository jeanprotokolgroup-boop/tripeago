import { pool } from './pool.js';

export async function ensureSessionSchema() {
  try {
    const check = await pool.query(
      `SELECT column_name
       FROM information_schema.columns
       WHERE table_schema = 'public'
         AND (
           (table_name = 'users' AND column_name = 'active_session_id')
           OR (table_name = 'driver_profiles' AND column_name = 'pago_movil_bank')
           OR (table_name = 'trips' AND column_name = 'payment_method')
         )`
    );
    const found = new Set(check.rows.map((r) => r.column_name));
    if (found.has('active_session_id') && found.has('pago_movil_bank') && found.has('payment_method')) {
      return true;
    }

    const statements = [
      'ALTER TABLE users ADD COLUMN IF NOT EXISTS active_session_id VARCHAR(64)',
      'ALTER TABLE users ADD COLUMN IF NOT EXISTS active_session_started_at TIMESTAMPTZ',
      'ALTER TABLE users ADD COLUMN IF NOT EXISTS active_session_expires_at TIMESTAMPTZ',
      'ALTER TABLE users ADD COLUMN IF NOT EXISTS active_session_ip VARCHAR(64)',
      'ALTER TABLE users ADD COLUMN IF NOT EXISTS active_session_user_agent VARCHAR(255)',
      'CREATE INDEX IF NOT EXISTS idx_users_active_session ON users (id, active_session_id) WHERE active_session_id IS NOT NULL',
      "ALTER TABLE driver_profiles ADD COLUMN IF NOT EXISTS pago_movil_bank VARCHAR(100) DEFAULT 'Banco Banesco (0134)'",
      'ALTER TABLE driver_profiles ADD COLUMN IF NOT EXISTS pago_movil_phone VARCHAR(40)',
      'ALTER TABLE driver_profiles ADD COLUMN IF NOT EXISTS pago_movil_cedula VARCHAR(30)',
      'ALTER TABLE driver_profiles ADD COLUMN IF NOT EXISTS usdt_email VARCHAR(180)',
      'ALTER TABLE driver_profiles ADD COLUMN IF NOT EXISTS binance_id VARCHAR(60)',
      "ALTER TABLE trips ADD COLUMN IF NOT EXISTS payment_method VARCHAR(20) NOT NULL DEFAULT 'pago_movil'",
      'ALTER TABLE trips ADD COLUMN IF NOT EXISTS pago_movil_dismissed BOOLEAN NOT NULL DEFAULT FALSE',
    ];

    for (const sql of statements) {
      await pool.query(sql);
    }

    console.log('[SessionSchema] Columnas de sesión única y Pago Móvil verificadas/creadas.');
    return true;
  } catch (err) {
    console.warn('[SessionSchema] No se pudo verificar/crear columnas de esquema:', err.message);
    return false;
  }
}
