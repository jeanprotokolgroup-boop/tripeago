import dotenv from 'dotenv';

dotenv.config();

function normalizeServiceUrl(raw, fallback) {
  const value = (raw || fallback || '').trim().replace(/\/$/, '');
  if (!value) return '';
  if (/^https?:\/\//i.test(value)) return value;
  const scheme = value.includes(':') && !value.includes('.onrender.com') ? 'http://' : 'https://';
  return `${scheme}${value}`;
}

const rawCorsOrigins = (process.env.CORS_ALLOWED_ORIGINS || 'http://localhost:8000,http://127.0.0.1:8000')
  .split(',')
  .map((o) => o.trim().replace(/\/$/, ''))
  .filter(Boolean);

if (process.env.WEB_PUBLIC_HOST) {
  const webUrl = normalizeServiceUrl(process.env.WEB_PUBLIC_HOST, '');
  if (webUrl && !rawCorsOrigins.includes(webUrl)) {
    rawCorsOrigins.push(webUrl);
  }
}

const databaseUrl =
  process.env.DATABASE_URL ||
  process.env.DATABASE_URL_NODE ||
  'postgresql://tripeago_node:tripeago_node_pass@localhost:5432/tripeago';

export const env = {
  nodeEnv: process.env.NODE_ENV || 'development',
  port: Number(process.env.PORT || 3001),
  defaultTenantId: process.env.DEFAULT_TENANT_ID || '11111111-1111-4111-8111-111111111111',
  databaseUrl,
  pgSsl:
    process.env.PGSSLMODE === 'require' ||
    databaseUrl.includes('sslmode=require') ||
    databaseUrl.includes('.render.com'),
  autoMigrate: process.env.AUTO_MIGRATE === 'true',
  redisUrl: process.env.REDIS_URL || 'redis://:tripeago_redis_pass@localhost:6379/0',
  jwtSecret: process.env.JWT_SECRET || 'tripeago_super_secret_jwt_key_change_me_2026_min_32_chars',
  jwtExpiresIn: process.env.JWT_EXPIRES_IN || '8h',
  socketTokenSecret:
    process.env.SOCKET_TOKEN_SECRET || 'tripeago_socket_token_secret_change_me_2026_min_32_chars',
  socketTokenTtlSeconds: Number(process.env.SOCKET_TOKEN_TTL_SECONDS || 300),
  internalServiceKey: process.env.INTERNAL_SERVICE_KEY || 'tripeago_internal_x_key_change_me_2026',
  pythonApiUrl: normalizeServiceUrl(process.env.PYTHON_API_URL, 'http://localhost:8001'),
  selfPublicUrl: normalizeServiceUrl(process.env.RENDER_EXTERNAL_URL || process.env.SELF_PUBLIC_URL, ''),
  corsOrigins: rawCorsOrigins,
  corsAllowRenderSubdomains: process.env.CORS_ALLOW_RENDER_SUBDOMAINS === 'true',
  isOriginAllowed(origin) {
    if (!origin) return true;
    if (rawCorsOrigins.includes(origin) || rawCorsOrigins.includes('*')) return true;
    if (
      process.env.CORS_ALLOW_RENDER_SUBDOMAINS === 'true' &&
      /^https:\/\/[a-z0-9-]+\.onrender\.com$/i.test(origin)
    ) {
      return true;
    }
    return false;
  },
  loginMaxAttempts: Number(process.env.LOGIN_MAX_ATTEMPTS || 5),
  loginLockTtlSeconds: Number(process.env.LOGIN_LOCK_TTL_SECONDS || 900),
};
