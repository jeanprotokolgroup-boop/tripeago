import pg from 'pg';
import { env } from '../config/env.js';

const { Pool } = pg;

export const pool = new Pool({
  connectionString: env.databaseUrl,
  ssl: env.pgSsl ? { rejectUnauthorized: false } : false,
  max: 20,
  idleTimeoutMillis: 30000,
  connectionTimeoutMillis: 5000,
});

pool.on('error', (err) => {
  console.error('[PG Pool] Unexpected idle client error:', err.message);
});

const UUID_REGEX = /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i;

/**
 * Ejecuta una transacción aplicando SET LOCAL app.tenant_id para garantizar
 * el aislamiento Row Level Security (RLS) de PostgreSQL 18.
 */
export async function withTenant(tenantId, callback) {
  if (!tenantId || !UUID_REGEX.test(tenantId)) {
    const err = new Error('tenant_id inválido para contexto RLS');
    err.status = 400;
    throw err;
  }

  const client = await pool.connect();
  try {
    await client.query('BEGIN');
    await client.query("SELECT set_config('app.tenant_id', $1, true)", [tenantId]);
    const result = await callback(client);
    await client.query('COMMIT');
    return result;
  } catch (err) {
    await client.query('ROLLBACK').catch(() => {});
    throw err;
  } finally {
    client.release();
  }
}

/**
 * Resuelve el tenant_id por slug usando la función SECURITY DEFINER
 * antes de que exista un JWT autenticado (login / register).
 */
export async function resolveTenant(slugOrId) {
  if (!slugOrId) {
    return env.defaultTenantId;
  }
  if (UUID_REGEX.test(slugOrId)) {
    return slugOrId;
  }
  const res = await pool.query('SELECT id FROM resolve_tenant_by_slug($1)', [slugOrId]);
  if (res.rows.length === 0) {
    const err = new Error(`Tenant '${slugOrId}' no encontrado o inactivo`);
    err.status = 404;
    throw err;
  }
  return res.rows[0].id;
}

export async function checkDbHealth() {
  const res = await pool.query('SELECT 1 AS ok');
  return res.rows[0]?.ok === 1;
}
