import jwt from 'jsonwebtoken';
import { env } from '../config/env.js';
import { pool } from '../db/pool.js';
import { redisStore } from '../store/redisStore.js';

function isSessionRowValid(row, payload) {
  if (!row || !row.is_active) {
    return { ok: false, error: 'Tu cuenta se encuentra inactiva.', code: 'USER_INACTIVE' };
  }
  if (
    (payload.email && String(row.email).toLowerCase() !== String(payload.email).toLowerCase()) ||
    String(row.role) !== String(payload.role)
  ) {
    return {
      ok: false,
      error: 'La sesión no coincide con el correo y rol del usuario.',
      code: 'SESSION_MISMATCH',
    };
  }
  const expiresAtMs = Number(row.expires_at_ms || 0);
  if (!row.active_session_id || row.active_session_id !== payload.sid || expiresAtMs <= Date.now()) {
    return {
      ok: false,
      error: 'Tu sesión ya no está activa o fue cerrada desde otro navegador/dispositivo.',
      code: 'SESSION_REVOKED',
    };
  }
  return { ok: true };
}

export async function verifyJwt(req, res, next) {
  const authHeader = req.headers.authorization || '';
  if (!authHeader.startsWith('Bearer ')) {
    return res.status(401).json({ error: 'Token Bearer requerido', code: 'UNAUTHORIZED' });
  }
  const token = authHeader.slice(7).trim();
  let payload;
  try {
    payload = jwt.verify(token, env.jwtSecret);
  } catch {
    return res.status(401).json({ error: 'Token inválido o expirado', code: 'TOKEN_EXPIRED' });
  }

  if (!payload.sub || !payload.role || !payload.sid) {
    return res.status(401).json({ error: 'JWT incompleto o sin identificador de sesión', code: 'INVALID_TOKEN' });
  }

  try {
    const cached = await redisStore.getCachedSession(payload.sub);
    if (cached && cached.active_session_id === payload.sid) {
      const checkCached = isSessionRowValid(cached, payload);
      if (checkCached.ok) {
        req.user = {
          id: payload.sub,
          role: payload.role,
          email: payload.email,
          fullName: payload.full_name,
          sessionId: payload.sid,
        };
        req.rawJwt = token;
        return next();
      }
    }

    const resDb = await pool.query(
      `SELECT id, email, role, is_active, active_session_id,
              COALESCE(EXTRACT(EPOCH FROM active_session_expires_at) * 1000, 0) AS expires_at_ms
       FROM users
       WHERE id = $1
       LIMIT 1`,
      [payload.sub]
    );
    const row = resDb.rows[0];
    const checkDb = isSessionRowValid(row, payload);
    if (!checkDb.ok) {
      return res.status(401).json({ error: checkDb.error, code: checkDb.code });
    }

    await redisStore.setCachedSession(payload.sub, {
      id: row.id,
      email: row.email,
      role: row.role,
      is_active: row.is_active,
      active_session_id: row.active_session_id,
      expires_at_ms: Number(row.expires_at_ms || 0),
    });

    req.user = {
      id: payload.sub,
      role: payload.role,
      email: payload.email,
      fullName: payload.full_name,
      sessionId: payload.sid,
    };
    req.rawJwt = token;
    return next();
  } catch (err) {
    return next(err);
  }
}

export function requireRole(...roles) {
  return (req, res, next) => {
    if (!req.user || !roles.includes(req.user.role)) {
      return res.status(403).json({
        error: `Acceso denegado. Se requiere rol: ${roles.join(', ')}`,
        code: 'FORBIDDEN',
      });
    }
    return next();
  };
}

export function requireInternalKey(req, res, next) {
  const key = req.headers['x-internal-key'];
  if (!key || key !== env.internalServiceKey) {
    return res.status(401).json({ error: 'Clave interna inválida (X-Internal-Key)', code: 'INVALID_INTERNAL_KEY' });
  }
  return next();
}
