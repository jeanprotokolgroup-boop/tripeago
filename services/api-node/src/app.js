import express from 'express';
import cors from 'cors';
import helmet from 'helmet';
import { env } from './config/env.js';
import { checkDbHealth } from './db/pool.js';
import { redisStore } from './store/redisStore.js';
import authRoutes from './modules/auth/authRoutes.js';
import tripRoutes from './modules/trips/tripRoutes.js';
import { alertRouter } from './realtime/alertService.js';
import { errorHandler, notFoundHandler } from './middleware/errorHandler.js';

export function createApp() {
  const app = express();

  app.use(helmet());
  app.use(
    cors({
      origin(origin, callback) {
        if (env.isOriginAllowed(origin)) {
          return callback(null, true);
        }
        return callback(new Error(`Origen CORS no permitido: ${origin}`));
      },
      credentials: true,
    })
  );
  app.use(express.json({ limit: '1mb' }));

  app.get('/health', async (_req, res) => {
    let dbOk = false;
    try {
      dbOk = await checkDbHealth();
    } catch {
      dbOk = false;
    }
    const status = dbOk ? 200 : 503;
    res.status(status).json({
      service: 'tripeago-api-node',
      status: dbOk ? 'ok' : 'degraded',
      postgres: dbOk ? 'connected' : 'disconnected',
      redis: redisStore.isHealthy() ? 'connected' : 'degraded_unavailable',
      timestamp: new Date().toISOString(),
    });
  });

  app.use('/api', authRoutes);
  app.use('/api', tripRoutes);
  app.use('/', alertRouter);

  app.use(notFoundHandler);
  app.use(errorHandler);

  return app;
}
