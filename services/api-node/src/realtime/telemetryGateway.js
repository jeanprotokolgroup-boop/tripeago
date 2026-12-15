import jwt from 'jsonwebtoken';
import { Server } from 'socket.io';
import { createAdapter } from '@socket.io/redis-adapter';
import { env } from '../config/env.js';
import { pool, withTransaction } from '../db/pool.js';
import { redisStore } from '../store/redisStore.js';
import { pythonClient } from '../clients/pythonClient.js';
import { isInsideVenezuela } from '../utils/geo.js';
import { bindAuthRealtimeEmitter } from '../modules/auth/authService.js';
import { bindTripRealtimeEmitter } from '../modules/trips/tripService.js';
import { bindAlertSocketIo, bindSessionEventHandler } from './alertService.js';

async function handleSessionEvent(io, evt = {}) {
  const userId = String(evt.user_id || '');
  if (!userId) return;

  if (evt.type === 'duplicate_login_attempt') {
    io.to(`user:${userId}`).emit('auth:session_alert', {
      type: 'duplicate_login_attempt',
      title: 'Alerta: Intento de acceso duplicado',
      message: 'Se bloqueó un intento de inicio de sesión con tu correo y rol porque ya tienes esta sesión abierta.',
      email: evt.email || '',
      role: evt.role || '',
      role_label: evt.role_label || '',
      attempted_ip: evt.attempted_ip || null,
      attempted_at: evt.attempted_at || new Date().toISOString(),
    });
    return;
  }

  if (evt.type === 'session_revoked') {
    const sockets = await io.in(`user:${userId}`).fetchSockets();
    for (const s of sockets) {
      if (!evt.new_session_id || s.user?.sessionId !== evt.new_session_id) {
        s.emit('auth:session_revoked', {
          type: 'session_revoked',
          message: 'Tu sesión fue cerrada porque se inició una nueva sesión con tu correo y rol en otro navegador o dispositivo.',
          revoked_at: new Date().toISOString(),
        });
        setTimeout(() => s.disconnect(true), 250);
      }
    }
    return;
  }

  if (evt.type === 'session_logged_out') {
    const sockets = await io.in(`user:${userId}`).fetchSockets();
    for (const s of sockets) {
      if (!evt.revoked_session_id || s.user?.sessionId === evt.revoked_session_id) {
        s.disconnect(true);
      }
    }
  }
}

/**
 * TelemetryGateway — Socket.IO 4.8.x + @socket.io/redis-adapter
 * Autentica con socketToken (5 min), retransmite `trip:location` al pasajero y admin
 * con baja latencia y reenvía en paralelo cada punto GPS a Python (con cola Redis si falla).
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

  // Autenticación estricta mediante socket-token (TTL 5 min) + validación de sesión única activa
  io.use(async (socket, next) => {
    const token = socket.handshake.auth?.token || socket.handshake.query?.token;
    if (!token) {
      return next(new Error('socket_token requerido'));
    }
    let payload;
    try {
      payload = jwt.verify(String(token), env.socketTokenSecret);
    } catch {
      return next(new Error('socket_token expirado o inválido'));
    }

    if (payload.purpose !== 'wss' || !payload.sub || !payload.role || !payload.sid) {
      return next(new Error('socket_token inválido o sin sesión activa'));
    }

    try {
      const resDb = await pool.query(
        `SELECT is_active, role, active_session_id,
                (active_session_expires_at IS NOT NULL AND active_session_expires_at > NOW()) AS session_not_expired
         FROM users
         WHERE id = $1
         LIMIT 1`,
        [payload.sub]
      );
      const row = resDb.rows[0];
      if (
        !row ||
        !row.is_active ||
        row.role !== payload.role ||
        !row.active_session_id ||
        row.active_session_id !== payload.sid ||
        !row.session_not_expired
      ) {
        return next(new Error('La sesión ya no está activa'));
      }

      socket.user = {
        id: payload.sub,
        role: payload.role,
        fullName: payload.full_name || '',
        sessionId: payload.sid,
      };
      return next();
    } catch {
      return next(new Error('Error validando sesión de socket'));
    }
  });

  io.on('connection', (socket) => {
    const { id: userId, role } = socket.user;

    socket.join(`user:${userId}`);
    if (role === 'admin') {
      socket.join('admins');
    } else if (role === 'driver') {
      socket.join('drivers');
    }

    // Unirse al room de un viaje específico verificando pertenencia
    socket.on('trip:join', async ({ trip_id } = {}, ack) => {
      try {
        if (!trip_id) throw new Error('trip_id requerido');
        const allowed = await withTransaction(async (client) => {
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

        const tripCheck = await withTransaction(async (client) => {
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
        await redisStore.setDriverLastPosition(userId, pointPayload);

        // 2. Retransmitir de inmediato al room del viaje y admins (sin esperar a Python)
        io.to(`trip:${trip_id}`).emit('trip:location', pointPayload);
        io.to('admins').emit('trip:location', pointPayload);

        if (typeof ack === 'function') {
          ack({ ok: true, broadcasted: true, recorded_at: pointPayload.recorded_at });
        }

        // 3. Reenviar en paralelo a Python para persistencia y detección de alertas (CU-17)
        void pythonClient.ingestTelemetryPoint(pointPayload);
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

        await redisStore.setDriverLastPosition(userId, payload);
        io.to('admins').emit('driver:location', payload);

        if (typeof ack === 'function') {
          ack({ ok: true, broadcasted: true, recorded_at: payload.recorded_at });
        }
      } catch (err) {
        if (typeof ack === 'function') ack({ ok: false, error: err.message });
      }
    });
  });

  bindAlertSocketIo(io);
  bindSessionEventHandler((evt) => handleSessionEvent(io, evt));
  bindTripRealtimeEmitter({
    emitTripRequested(trip) {
      io.to('drivers').emit('trip:requested', trip);
      io.to('admins').emit('trip:status', trip);
    },
    emitTripStatus(trip) {
      io.to(`trip:${trip.id}`).emit('trip:status', trip);
      io.to(`user:${trip.passenger_id}`).emit('trip:status', trip);
      if (trip.driver_id) {
        io.to(`user:${trip.driver_id}`).emit('trip:status', trip);
      }
      io.to('admins').emit('trip:status', trip);
    },
    emitTripArrived(trip) {
      const shortCode = `#TG-${String(trip.id || '').slice(0, 4).toUpperCase()}`;
      const fareUsd = Number(trip.final_fare_usd ?? trip.estimated_fare_usd ?? 0).toFixed(2);
      const fareVes = Number(trip.final_fare_ves ?? trip.estimated_fare_ves ?? 0).toFixed(2);
      const arrivalAlert = {
        id: `arrived-${trip.id}`,
        trip_id: trip.id,
        driver_id: trip.driver_id || null,
        passenger_id: trip.passenger_id || null,
        event_type: 'trip_arrived',
        severity: 'low',
        message: `Llegada al destino confirmada (${shortCode}): ${trip.destination_address || 'Destino'} • Tarifa final $${fareUsd} (Bs. ${fareVes})`,
        lat: Number(trip.destination_lat ?? 0) || null,
        lng: Number(trip.destination_lng ?? 0) || null,
        destination_address: trip.destination_address || '',
        final_fare_usd: Number(fareUsd),
        final_fare_ves: Number(fareVes),
        created_at: trip.completed_at || new Date().toISOString(),
      };
      io.to('admins').emit('admin:alert', arrivalAlert);
      io.to(`trip:${trip.id}`).emit('trip:arrived', arrivalAlert);
      if (trip.driver_id) {
        io.to(`user:${trip.driver_id}`).emit('trip:arrived', arrivalAlert);
      }
      if (trip.passenger_id) {
        io.to(`user:${trip.passenger_id}`).emit('trip:arrived', arrivalAlert);
      }
    },
    emitDriverAvailability(payload) {
      io.to('admins').emit('driver:availability', payload);
    },
    emitTripPagoMovil(trip) {
      if (!trip || !trip.driver_pago_movil || !trip.passenger_id) return;
      const pm = trip.driver_pago_movil;
      const payload = {
        trip_id: trip.id,
        driver_id: trip.driver_id || null,
        passenger_id: trip.passenger_id,
        pago_movil: pm,
        payment_method: trip.payment_method || 'pago_movil',
        message: `¡Tu chofer ${pm.driver_name} aceptó la carrerita! Datos de Pago Móvil: ${pm.bank} • Tel: ${pm.phone} • C.I.: ${pm.cedula}`,
        created_at: new Date().toISOString(),
      };
      io.to(`trip:${trip.id}`).emit('trip:pago_movil', payload);
      io.to(`user:${trip.passenger_id}`).emit('trip:pago_movil', payload);
    },
    emitTripPaymentMethod(trip) {
      if (!trip || !trip.id) return;
      const isCash = trip.payment_method === 'cash';
      const payload = {
        trip_id: trip.id,
        payment_method: trip.payment_method,
        pago_movil_dismissed: Boolean(trip.pago_movil_dismissed),
        message: isCash
          ? 'El pasajero canceló el Pago Móvil y confirmó que pagará en efectivo.'
          : 'El pasajero seleccionó Pago Móvil.',
        updated_at: new Date().toISOString(),
      };
      io.to(`trip:${trip.id}`).emit('trip:payment_method', payload);
      if (trip.passenger_id) {
        io.to(`user:${trip.passenger_id}`).emit('trip:payment_method', payload);
      }
      if (trip.driver_id) {
        io.to(`user:${trip.driver_id}`).emit('trip:payment_method', payload);
      }
    },
  });

  bindAuthRealtimeEmitter({
    emitDriverAvailability(payload) {
      io.to('admins').emit('driver:availability', payload);
    },
    emitSessionEvent(evt) {
      void handleSessionEvent(io, evt);
    },
    emitDriverVehicleApprovalAlert(info) {
      const catLabels = {
        moto: 'Moto Al Tiro',
        standard: 'TripeaGo Auto',
        comfort: 'Full Equipo',
        xl: 'Camionetón',
      };
      const newLbl = catLabels[info.category] || info.category;
      const changedFieldsText = Array.isArray(info.changed_fields) && info.changed_fields.length > 0
        ? info.changed_fields.join(', ')
        : 'Datos del vehículo';
      const docAlert = {
        id: `doc-review-${info.driver_id}-${Date.now()}`,
        trip_id: null,
        driver_id: info.driver_id,
        driver_name: info.driver_name || 'Conductor',
        license_number: info.license_number || '',
        event_type: 'driver_doc_review',
        severity: 'high',
        message: `Solicitud pendiente por aprobar: ${info.driver_name || 'Conductor'} modificó datos de su vehículo (${changedFieldsText} • ${info.brand} ${info.model} ${info.plate} - ${newLbl}). Ruedo suspendido hasta presentar documentos y recibir aprobación.`,
        previous_category: info.previous_category,
        changed_fields: info.changed_fields || [],
        category: info.category,
        brand: info.brand || '',
        model: info.model || '',
        year: info.year || null,
        color: info.color || '',
        plate: info.plate,
        created_at: new Date().toISOString(),
      };
      io.to('admins').emit('admin:alert', docAlert);
      io.to('admins').emit('driver:pending_approval', docAlert);
    },
  });

  return io;
}
