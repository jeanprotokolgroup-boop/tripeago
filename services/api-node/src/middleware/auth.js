import jwt from 'jsonwebtoken';
import { env } from '../config/env.js';

export function verifyJwt(req, res, next) {
  const authHeader = req.headers.authorization || '';
  if (!authHeader.startsWith('Bearer ')) {
    return res.status(401).json({ error: 'Token Bearer requerido', code: 'UNAUTHORIZED' });
  }
  const token = authHeader.slice(7).trim();
  try {
    const payload = jwt.verify(token, env.jwtSecret);
    if (!payload.sub || !payload.role || !payload.tenant_id) {
      return res.status(401).json({ error: 'JWT incompleto', code: 'INVALID_TOKEN' });
    }
    req.user = {
      id: payload.sub,
      role: payload.role,
      tenantId: payload.tenant_id,
      email: payload.email,
      fullName: payload.full_name,
    };
    req.rawJwt = token;
    return next();
  } catch (err) {
    return res.status(401).json({ error: 'Token inválido o expirado', code: 'TOKEN_EXPIRED' });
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
