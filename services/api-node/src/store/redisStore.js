import { createClient } from 'redis';
import { env } from '../config/env.js';

const LOGIN_TTL_SECONDS = env.loginLockTtlSeconds;
const LAST_POS_TTL_SECONDS = 300;
const RETRY_QUEUE_TTL_SECONDS = 3600;

/**
 * RedisStore — Almacén temporal con TTL y prefijo estricto `tenant:{tenantId}:...`
 * Tolerante a caída de Redis: nunca bloquea ni pierde datos de dominio.
 */
class RedisStore {
  constructor() {
    this.client = null;
    this.pubClient = null;
    this.subClient = null;
    this.ready = false;
  }

  async connect() {
    try {
      this.client = createClient({
        url: env.redisUrl,
        socket: {
          connectTimeout: 1500,
          reconnectStrategy: (retries) => Math.min(retries * 250, 5000),
        },
      });

      this.client.on('ready', () => {
        this.ready = true;
        console.log('[RedisStore] Conectado a Redis 8.12.0');
      });

      this.client.on('error', (err) => {
        if (this.ready) {
          console.warn('[RedisStore] Redis desconectado (modo degradado):', err.message);
        }
        this.ready = false;
      });

      this.client.on('end', () => {
        this.ready = false;
      });

      await this.client.connect();
      this.ready = true;

      this.pubClient = this.client.duplicate();
      this.subClient = this.client.duplicate();
      this.pubClient.on('error', () => {});
      this.subClient.on('error', () => {});
      await Promise.all([this.pubClient.connect(), this.subClient.connect()]);
    } catch (err) {
      this.ready = false;
      console.warn('[RedisStore] No se pudo conectar a Redis al inicio; operando en modo degradado:', err.message);
    }
  }

  isHealthy() {
    return Boolean(this.ready && this.client?.isOpen);
  }

  key(tenantId, suffix) {
    return `tenant:${tenantId}:${suffix}`;
  }

  // --- Rate Limit de Login ---
  async getLoginAttempts(tenantId, email) {
    if (!this.isHealthy()) return 0;
    try {
      const k = this.key(tenantId, `login:attempts:${email.toLowerCase()}`);
      const val = await this.client.get(k);
      return Number(val || 0);
    } catch {
      return 0;
    }
  }

  async incrementLoginAttempts(tenantId, email) {
    if (!this.isHealthy()) return { count: 0, ttl: LOGIN_TTL_SECONDS };
    try {
      const k = this.key(tenantId, `login:attempts:${email.toLowerCase()}`);
      const count = await this.client.incr(k);
      if (count === 1) {
        await this.client.expire(k, LOGIN_TTL_SECONDS);
      }
      const ttl = await this.client.ttl(k);
      return { count, ttl: ttl > 0 ? ttl : LOGIN_TTL_SECONDS };
    } catch {
      return { count: 0, ttl: LOGIN_TTL_SECONDS };
    }
  }

  async clearLoginAttempts(tenantId, email) {
    if (!this.isHealthy()) return;
    try {
      const k = this.key(tenantId, `login:attempts:${email.toLowerCase()}`);
      await this.client.del(k);
    } catch {
      // ignore in degraded mode
    }
  }

  // --- Última posición del conductor (TTL 5 min) ---
  async setDriverLastPosition(tenantId, driverId, payload) {
    if (!this.isHealthy()) return false;
    try {
      const k = this.key(tenantId, `driver:${driverId}:last_pos`);
      await this.client.set(k, JSON.stringify(payload), { EX: LAST_POS_TTL_SECONDS });
      return true;
    } catch {
      return false;
    }
  }

  async getDriverLastPosition(tenantId, driverId) {
    if (!this.isHealthy()) return null;
    try {
      const k = this.key(tenantId, `driver:${driverId}:last_pos`);
      const raw = await this.client.get(k);
      return raw ? JSON.parse(raw) : null;
    } catch {
      return null;
    }
  }

  // --- Cola de reintento de puntos GPS si Python no responde ---
  async enqueueTelemetryRetry(tenantId, pointPayload) {
    if (!this.isHealthy()) return false;
    try {
      const k = this.key(tenantId, 'telemetry:retry_queue');
      await this.client.rPush(k, JSON.stringify({ tenantId, payload: pointPayload, queuedAt: new Date().toISOString() }));
      await this.client.expire(k, RETRY_QUEUE_TTL_SECONDS);
      return true;
    } catch {
      return false;
    }
  }

  async popTelemetryRetryBatch(tenantId, maxItems = 25) {
    if (!this.isHealthy()) return [];
    const k = this.key(tenantId, 'telemetry:retry_queue');
    const items = [];
    try {
      for (let i = 0; i < maxItems; i++) {
        const raw = await this.client.lPop(k);
        if (!raw) break;
        items.push(JSON.parse(raw));
      }
      return items;
    } catch {
      return items;
    }
  }

  async listRetryQueueTenants() {
    if (!this.isHealthy()) return [];
    try {
      const keys = await this.client.keys('tenant:*:telemetry:retry_queue');
      return keys
        .map((k) => {
          const parts = k.split(':');
          return parts.length >= 4 ? parts[1] : null;
        })
        .filter(Boolean);
    } catch {
      return [];
    }
  }

  async close() {
    const clients = [this.pubClient, this.subClient, this.client].filter(Boolean);
    await Promise.allSettled(clients.map((c) => c.quit()));
  }
}

export const redisStore = new RedisStore();
