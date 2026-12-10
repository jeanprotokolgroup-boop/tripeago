import jwt from 'jsonwebtoken';
import { Server } from 'socket.io';
import { createAdapter } from '@socket.io/redis-adapter';
import { env } from '../config/env.js';
import { withTenant } from '../db/pool.js';
import { redisStore } from '../store/redisStore.js';
import { pythonClient } from '../clients/pythonClient.js';
import { isInsideVenezuela } from '../utils/geo.js';
import { bindTripRealtimeEmitter } from '../modules/trips/tripService.js';
import { bindAlertSocketIo } from './alertService.js';

/**
 * TelemetryGateway — Socket.IO 4.8.x + @socket.io/redis-adapter
 * Autentica con socketToken (5 min), aisla rooms por tenant_id,
 * retransmite `trip:location` al pasajero y admin con baja latencia
 * y reenvía en paralelo cada punto GPS a Python (con cola Redis si falla).
 */
export function setupTelemetryGateway(httpServer) {
  const io = new Server(httpServer, {
    cors: {
      origin(origin, callback) {
        if (env.isOriginAllowed(origin)) {
          return callback(null, true);
        }
        return callback(new Error(`Origen Socket.IO no permitido: ${origin}`));
      },
      methods: ['GET', 'POST'],
      credentials: true,
    },
    transports: ['websocket', 'polling'],
  });

  if (redisStore.isHealthy() && redisStore.pubClient && redisStore.subClient) {
    io.adapter(createAdapter(redisStore.pubClient, redisStore.subClient));
    console.log('[TelemetryGateway] @socket.io/redis-adapter activo');
  } else {
    console.warn('[TelemetryGateway] Operando sin Redis adapter (modo instancia única)');
  }

  // Autenticación estricta mediante socket-token (TTL 5 min)
  io.use((socket, next) => {
    const token = socket.handshake.auth?.token || socket.handshake.query?.token;
    if (!token) {
      return next(new Error('socket_token requerido'));
    }
    try {
      const payload = jwt.verify(String(token), env.socketTokenSecret);
      if (payload.purpose !== 'wss' || !payload.sub || !payload.tenant_id || !payload.role) {
        return next(new Error('socket_token inválido'));
      }
      socket.user = {
        id: payload.sub,
        role: payload.role,
        tenantId: payload.tenant_id,
        fullName: payload.full_name || '',
      };
      return next();
    } catch {
      return next(new Error('socket_token expirado o inválido'));
    }
  });

  io.on('connection', (socket) => {
    const { id: userId, role, tenantId } = socket.user;

    socket.join(`tenant:${tenantId}:user:${userId}`);
    if (role === 'admin') {
      socket.join(`tenant:${tenantId}:admins`);
    } else if (role === 'driver') {
      socket.join(`tenant:${tenantId}:drivers`);
    }

    // Unirse al room de un viaje específico (verificando pertenencia y tenant vía RLS)
    socket.on('trip:join', async ({ trip_id } = {}, ack) => {
      try {
        if (!trip_id) throw new Error('trip_id requerido');
        const allowed = await withTenant(tenantId, async (client) => {
          const res = await client.query(
            `SELECT id, passenger_id, driver_id, status FROM trips WHERE id = $1`,
            [trip_id]
          );
          if (res.rows.length === 0) return null;
          const t = res.rows[0];
          if (role === 'admin' || t.passenger_id === userId || t.driver_id === userId) {
            return t;
          }
          return null;
        });

        if (!allowed) {
          if (typeof ack === 'function') ack({ ok: false, error: 'Sin permiso para este viaje' });
          return;
        }
        socket.join(`trip:${trip_id}`);
        if (typeof ack === 'function') ack({ ok: true, trip_id, status: allowed.status });
      } catch (err) {
        if (typeof ack === 'function') ack({ ok: false, error: err.message });
      }
    });

    // CU-13: Telemetría GPS enviada por el conductor cada 3–5 s SOLO en in_progress
    socket.on('trip:location', async (data = {}, ack) => {
      try {
        if (role !== 'driver') {
          if (typeof ack === 'function') ack({ ok: false, error: 'Solo conductores emiten ubicación' });
          return;
        }

        const { trip_id, lat, lng, speed_kmh = 0, heading = 0, accuracy_m = 10, recorded_at } = data;
        if (!trip_id || !isInsideVenezuela(lat, lng)) {
          if (typeof ack === 'function') {
            ack({ ok: false, error: 'trip_id o coordenadas fuera de Venezuela (422)' });
          }
          return;
        }

        const tripCheck = await withTenant(tenantId, async (client) => {
          const res = await client.query(
            `SELECT id, status, driver_id, passenger_id FROM trips WHERE id = $1`,
            [trip_id]
          );
          return res.rows[0] || null;
        });

        if (!tripCheck || tripCheck.driver_id !== userId || tripCheck.status !== 'in_progress') {
          if (typeof ack === 'function') {
            ack({ ok: false, error: 'El GPS solo se transmite cuando el viaje está in_progress' });
          }
          return;
        }

        const pointPayload = {
          trip_id,
          driver_id: userId,
          lat: Number(lat),
          lng: Number(lng),
          speed_kmh: Math.max(0, Number(speed_kmh) || 0),
          heading: ((Number(heading) || 0) % 360 + 360) % 360,
          accuracy_m: Number(accuracy_m) || 10,
          recorded_at: recorded_at || new Date().toISOString(),
        };

        // 1. Actualizar última posición en Redis (TTL 5 min)
        await redisStore.setDriverLastPosition(tenantId, userId, pointPayload);

        // 2. Retransmitir de inmediato al room del viaje y admins (sin esperar a Python)
        io.to(`trip:${trip_id}`).emit('trip:location', pointPayload);
        io.to(`tenant:${tenantId}:admins`).emit('trip:location', pointPayload);

        if (typeof ack === 'function') {
          ack({ ok: true, broadcasted: true, recorded_at: pointPayload.recorded_at });
        }

        // 3. Reenviar en paralelo a Python para persistencia y detección de alertas (CU-17)
        // Si Python falla, PythonClient guarda el punto en la cola de reintento de Redis
        void pythonClient.ingestTelemetryPoint(tenantId, pointPayload);
      } catch (err) {
        if (typeof ack === 'function') ack({ ok: false, error: err.message });
      }
    });

    // Posición de conductor en línea sin viaje activo ("Pana en la calle")
    socket.on('driver:location', async (data = {}, ack) => {
      try {
        if (role !== 'driver') {
          if (typeof ack === 'function') ack({ ok: false, error: 'Solo conductores emiten ubicación' });
          return;
        }

        const { lat, lng, speed_kmh = 0, heading = 0, recorded_at } = data;
        if (!isInsideVenezuela(lat, lng)) {
          if (typeof ack === 'function') {
            ack({ ok: false, error: 'Coordenadas fuera de Venezuela (422)' });
          }
          return;
        }

        const payload = {
          driver_id: userId,
          full_name: socket.user.fullName,
          lat: Number(lat),
          lng: Number(lng),
          speed_kmh: Math.max(0, Number(speed_kmh) || 0),
          heading: ((Number(heading) || 0) % 360 + 360) % 360,
          recorded_at: recorded_at || new Date().toISOString(),
          source: 'live_gps',
        };

        await redisStore.setDriverLastPosition(tenantId, userId, payload);
        io.to(`tenant:${tenantId}:admins`).emit('driver:location', payload);

        if (typeof ack === 'function') {
          ack({ ok: true, broadcasted: true, recorded_at: payload.recorded_at });
        }
      } catch (err) {
        if (typeof ack === 'function') ack({ ok: false, error: err.message });
      }
    });
  });

  bindAlertSocketIo(io);
  bindTripRealtimeEmitter({
    emitTripRequested(tenantId, trip) {
      io.to(`tenant:${tenantId}:drivers`).emit('trip:requested', trip);
      io.to(`tenant:${tenantId}:admins`).emit('trip:status', trip);
    },
    emitTripStatus(tenantId, trip) {
      io.to(`trip:${trip.id}`).emit('trip:status', trip);
      io.to(`tenant:${tenantId}:user:${trip.passenger_id}`).emit('trip:status', trip);
      if (trip.driver_id) {
        io.to(`tenant:${tenantId}:user:${trip.driver_id}`).emit('trip:status', trip);
      }
      io.to(`tenant:${tenantId}:admins`).emit('trip:status', trip);
    },
    emitDriverAvailability(tenantId, payload) {
      io.to(`tenant:${tenantId}:admins`).emit('driver:availability', payload);
    },
  });

  return io;
}
