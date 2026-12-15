import http from 'node:http';
import { env } from './config/env.js';
import { createApp } from './app.js';
import { redisStore } from './store/redisStore.js';
import { setupTelemetryGateway } from './realtime/telemetryGateway.js';
import { pythonClient } from './clients/pythonClient.js';
import { pool } from './db/pool.js';
import { runAutoMigrations } from './db/migrate.js';
import { ensureSessionSchema } from './db/ensureSessionSchema.js';

async function bootstrap() {
  if (env.autoMigrate) {
    await runAutoMigrations();
  }
  await ensureSessionSchema();

  await redisStore.connect();

  const app = createApp();
  const server = http.createServer(app);
  setupTelemetryGateway(server);

  const retryWorker = pythonClient.startRetryWorker(10000);

  server.listen(env.port, '0.0.0.0', () => {
    console.log(`[TripeaGo API-Node] Escuchando en http://0.0.0.0:${env.port} (${env.nodeEnv})`);
  });

  const shutdown = async (signal) => {
    console.log(`[TripeaGo API-Node] Recibido ${signal}, cerrando ordenadamente...`);
    clearInterval(retryWorker);
    server.close(async () => {
      await redisStore.close();
      await pool.end().catch(() => {});
      process.exit(0);
    });
  };

  process.on('SIGINT', () => shutdown('SIGINT'));
  process.on('SIGTERM', () => shutdown('SIGTERM'));
}

bootstrap().catch((err) => {
  console.error('[TripeaGo API-Node] Error fatal en arranque:', err);
  process.exit(1);
});
