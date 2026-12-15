import fs from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { pool } from './pool.js';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);

async function resolveMigrationsDir() {
  const candidates = [
    process.env.MIGRATIONS_DIR,
    path.resolve('/app/migrations'),
    path.resolve(__dirname, '../../../../database/migrations'),
  ].filter(Boolean);

  for (const dir of candidates) {
    try {
      const stat = await fs.stat(dir);
      if (stat.isDirectory()) return dir;
    } catch {
      // probar siguiente ruta
    }
  }
  return null;
}

async function waitForDatabase(maxAttempts = 15, delayMs = 2000) {
  for (let attempt = 1; attempt <= maxAttempts; attempt++) {
    try {
      await pool.query('SELECT 1');
      return;
    } catch (err) {
      if (attempt === maxAttempts) throw err;
      console.warn(`[AutoMigrate] Esperando PostgreSQL (intento ${attempt}/${maxAttempts}): ${err.message}`);
      await new Promise((r) => setTimeout(r, delayMs));
    }
  }
}

/**
 * Ejecuta de forma idempotente las migraciones SQL 001..004 en despliegues cloud
 * como Render (donde PostgreSQL arranca vacío sin docker-entrypoint-initdb.d).
 */
export async function runAutoMigrations() {
  const dir = await resolveMigrationsDir();
  if (!dir) {
    console.warn('[AutoMigrate] Carpeta de migraciones no encontrada; omitiendo.');
    return;
  }

  await waitForDatabase();

  const entries = (await fs.readdir(dir))
    .filter((file) => /^\d+.*\.sql$/i.test(file))
    .sort((a, b) => a.localeCompare(b));

  for (const file of entries) {
    if (/seed/i.test(file)) {
      try {
        const cntRes = await pool.query('SELECT COUNT(*)::int AS cnt FROM users');
        const userCount = Number(cntRes.rows[0]?.cnt || 0);
        if (userCount > 0) {
          console.log(`[AutoMigrate] Omitiendo seed ${file} (BD ya tiene ${userCount} usuario(s)).`);
          continue;
        }
      } catch {
        // Si la tabla users aún no existe, continuar aplicando el script
      }
    }

    const fullPath = path.join(dir, file);
    const sql = await fs.readFile(fullPath, 'utf8');
    console.log(`[AutoMigrate] Aplicando ${file}...`);
    await pool.query(sql);
  }

  console.log(`[AutoMigrate] ${entries.length} migraciones aplicadas correctamente.`);
}
