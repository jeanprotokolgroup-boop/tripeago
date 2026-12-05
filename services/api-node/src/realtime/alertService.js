import { Router } from 'express';
import { requireInternalKey } from '../middleware/auth.js';

let ioRef = null;

export function bindAlertSocketIo(io) {
  ioRef = io;
}

/**
 * AlertService — Recibe alertas de telemetría detectadas por Python (CU-17)
 * vía POST /internal/alerts (protegido por X-Internal-Key) y las retransmite
 * inmediatamente por WSS (`admin:alert`) a los administradores del mismo tenant.
 */
export const alertRouter = Router();

alertRouter.post('/internal/alerts', requireInternalKey, (req, res) => {
  const {
    id,
    tenant_id,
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

  if (!tenant_id || !trip_id || !event_type || !message) {
    return res.status(422).json({
      error: 'tenant_id, trip_id, event_type y message son obligatorios',
      code: 'INVALID_ALERT_PAYLOAD',
    });
  }

  const alertPayload = {
    id: id || null,
    tenant_id,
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
    ioRef.to(`tenant:${tenant_id}:admins`).emit('admin:alert', alertPayload);
    ioRef.to(`trip:${trip_id}`).emit('trip:alert', alertPayload);
  }

  return res.status(202).json({
    dispatched: true,
    room: `tenant:${tenant_id}:admins`,
    alert: alertPayload,
  });
});
