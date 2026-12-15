import { Router } from 'express';
import { requireInternalKey } from '../middleware/auth.js';
import { redisStore } from '../store/redisStore.js';

let ioRef = null;
let sessionEventHandler = null;

export function bindAlertSocketIo(io) {
  ioRef = io;
}

export function bindSessionEventHandler(handler) {
  sessionEventHandler = handler;
}

/**
 * AlertService — Recibe alertas de telemetría detectadas por Python (CU-17)
 * vía POST /internal/alerts (protegido por X-Internal-Key) y las retransmite
 * inmediatamente por WSS (`admin:alert`) a los administradores.
 */
export const alertRouter = Router();

alertRouter.post('/internal/alerts', requireInternalKey, (req, res) => {
  const {
    id,
    trip_id,
    driver_id,
    event_type,
    severity = 'medium',
    message,
    lat,
    lng,
    metadata = {},
    created_at,
  } = req.body || {};

  if (!trip_id || !event_type || !message) {
    return res.status(422).json({
      error: 'trip_id, event_type y message son obligatorios',
      code: 'INVALID_ALERT_PAYLOAD',
    });
  }

  const alertPayload = {
    id: id || null,
    trip_id,
    driver_id: driver_id || null,
    event_type,
    severity,
    message,
    lat: lat ?? null,
    lng: lng ?? null,
    metadata,
    created_at: created_at || new Date().toISOString(),
  };

  if (ioRef) {
    ioRef.to('admins').emit('admin:alert', alertPayload);
    ioRef.to(`trip:${trip_id}`).emit('trip:alert', alertPayload);
  }

  return res.status(202).json({
    dispatched: true,
    room: 'admins',
    alert: alertPayload,
  });
});

alertRouter.post('/internal/auth/session-event', requireInternalKey, async (req, res) => {
  const payload = req.body || {};
  if (!payload.type || !payload.user_id) {
    return res.status(422).json({
      error: 'type y user_id son obligatorios',
      code: 'INVALID_SESSION_EVENT',
    });
  }
  if (payload.type === 'session_revoked' || payload.type === 'session_logged_out') {
    await redisStore.invalidateCachedSession(payload.user_id);
  }
  if (sessionEventHandler) {
    try {
      await sessionEventHandler(payload);
    } catch {
      // No fallar por desconexiones en tránsito
    }
  }
  return res.status(202).json({ dispatched: true, type: payload.type });
});
