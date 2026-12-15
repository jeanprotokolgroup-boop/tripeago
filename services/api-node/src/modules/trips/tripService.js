import { withTransaction } from '../../db/pool.js';
import { pythonClient } from '../../clients/pythonClient.js';
import { redisStore } from '../../store/redisStore.js';
import { assertVenezuelaCoordinates } from '../../utils/geo.js';

let realtimeEmitter = null;

export function bindTripRealtimeEmitter(emitter) {
  realtimeEmitter = emitter;
}

const ALLOWED_TRANSITIONS = {
  requested: ['accepted', 'cancelled'],
  accepted: ['in_progress', 'cancelled'],
  in_progress: ['completed', 'cancelled'],
  completed: [],
  cancelled: [],
};

function assertTransition(currentStatus, nextStatus) {
  const allowed = ALLOWED_TRANSITIONS[currentStatus] || [];
  if (!allowed.includes(nextStatus)) {
    const err = new Error(`Transición de estado inválida: ${currentStatus} -> ${nextStatus}`);
    err.status = 409;
    err.code = 'INVALID_STATE_TRANSITION';
    throw err;
  }
}

function buildDriverPagoMovil(row) {
  if (!row || !row.driver_id) return null;
  return {
    bank: row.driver_pago_movil_bank || row.pago_movil_bank || 'Banco Banesco (0134)',
    phone: row.driver_pago_movil_phone || row.pago_movil_phone || row.driver_phone || '0414-7788990',
    cedula: row.driver_pago_movil_cedula || row.pago_movil_cedula || 'V-18.442.119',
    driver_name: row.driver_name || 'Tu conductor',
    amount_usd: Number(row.final_fare_usd ?? row.estimated_fare_usd ?? 0),
    amount_ves: Number(row.final_fare_ves ?? row.estimated_fare_ves ?? 0),
  };
}

export const tripService = {
  /**
   * CU-03: Crear solicitud de viaje (valida Venezuela 422, cotiza en Python,
   * crea viaje en estado requested y avisa por WSS a los conductores en línea).
   */
  async createTrip(user, bearerToken, body) {
    const {
      origin_address,
      origin_lat,
      origin_lng,
      destination_address,
      destination_lat,
      destination_lng,
      vehicle_category = 'standard',
    } = body;

    if (!origin_address || !destination_address) {
      const err = new Error('origin_address y destination_address son obligatorios');
      err.status = 422;
      throw err;
    }

    assertVenezuelaCoordinates(origin_lat, origin_lng, 'coordenadas de origen');
    assertVenezuelaCoordinates(destination_lat, destination_lng, 'coordenadas de destino');

    const quote = await pythonClient.quoteFare(
      {
        origin_lat: Number(origin_lat),
        origin_lng: Number(origin_lng),
        destination_lat: Number(destination_lat),
        destination_lng: Number(destination_lng),
        origin_address,
        destination_address,
        vehicle_category,
      },
      bearerToken
    );

    const trip = await withTransaction(async (client) => {
      const activeRes = await client.query(
        `SELECT id, status FROM trips
         WHERE passenger_id = $1 AND status IN ('requested', 'accepted', 'in_progress')
         LIMIT 1`,
        [user.id]
      );
      if (activeRes.rows.length > 0) {
        const err = new Error('Ya tienes una carrerita activa en este momento.');
        err.status = 409;
        err.code = 'ACTIVE_TRIP_EXISTS';
        err.details = { trip_id: activeRes.rows[0].id };
        throw err;
      }

      const ins = await client.query(
        `INSERT INTO trips (
            passenger_id, status, vehicle_category,
            origin_address, origin_lat, origin_lng,
            destination_address, destination_lat, destination_lng,
            estimated_distance_km, estimated_duration_min,
            estimated_fare_usd, estimated_fare_ves, exchange_rate_bcv
         )
         VALUES ($1, 'requested', $2, $3, $4, $5, $6, $7, $8, $9, $10, $11, $12, $13)
         RETURNING *`,
        [
          user.id,
          vehicle_category,
          origin_address.trim(),
          Number(origin_lat),
          Number(origin_lng),
          destination_address.trim(),
          Number(destination_lat),
          Number(destination_lng),
          Number(quote.distance_km || 0),
          Number(quote.duration_min || 5),
          Number(quote.estimated_fare_usd || 2.5),
          Number(quote.estimated_fare_ves || 117.5),
          Number(quote.exchange_rate_bcv || 47.0),
        ]
      );
      return ins.rows[0];
    });

    if (realtimeEmitter) {
      realtimeEmitter.emitTripRequested(trip);
    }

    return { trip, quote };
  },

  /**
   * CU-10: Activar / desactivar disponibilidad del conductor ("En el ruedo")
   */
  async setDriverAvailability(user, isOnline) {
    const updated = await withTransaction(async (client) => {
      const dpRes = await client.query(
        `SELECT dp.id, dp.approval_status,
                (SELECT id FROM vehicles v WHERE v.driver_profile_id = dp.id AND v.is_active = TRUE LIMIT 1) AS vehicle_id
         FROM driver_profiles dp
         WHERE dp.user_id = $1`,
        [user.id]
      );
      if (dpRes.rows.length === 0) {
        const err = new Error('Perfil de conductor no encontrado');
        err.status = 404;
        throw err;
      }
      const dp = dpRes.rows[0];
      if (isOnline && dp.approval_status !== 'approved') {
        const err = new Error('Tu perfil de conductor aún no está aprobado por administración.');
        err.status = 403;
        err.code = 'DRIVER_NOT_APPROVED';
        throw err;
      }
      if (isOnline && !dp.vehicle_id) {
        const err = new Error('Debes registrar un vehículo activo antes de ponerte en el ruedo.');
        err.status = 422;
        err.code = 'VEHICLE_REQUIRED';
        throw err;
      }

      const upd = await client.query(
        `UPDATE driver_profiles SET is_online = $1 WHERE id = $2 RETURNING *`,
        [Boolean(isOnline), dp.id]
      );
      return upd.rows[0];
    });

    realtimeEmitter?.emitDriverAvailability?.({
      driver_id: user.id,
      is_online: Boolean(isOnline),
    });

    return updated;
  },

  /**
   * CU-11: Listar solicitudes pendientes (requested) para conductores aprobados y en línea
   */
  async listAvailableTrips() {
    return withTransaction(async (client) => {
      const res = await client.query(
        `SELECT t.*, p.full_name AS passenger_name, p.phone AS passenger_phone
         FROM trips t
         JOIN users p ON p.id = t.passenger_id
         WHERE t.status = 'requested'
         ORDER BY t.requested_at DESC
         LIMIT 25`
      );
      return res.rows;
    });
  },

  /**
   * CU-11: Aceptar solicitud (requested -> accepted)
   */
  async acceptTrip(user, tripId) {
    const trip = await withTransaction(async (client) => {
      const dpRes = await client.query(
        `SELECT dp.id, dp.approval_status, dp.is_online,
                dp.pago_movil_bank, dp.pago_movil_phone, dp.pago_movil_cedula,
                u.full_name AS driver_name, u.phone AS driver_phone,
                v.id AS vehicle_id, v.plate AS vehicle_plate, v.brand AS vehicle_brand,
                v.model AS vehicle_model, v.color AS vehicle_color
         FROM driver_profiles dp
         JOIN users u ON u.id = dp.user_id
         LEFT JOIN vehicles v ON v.driver_profile_id = dp.id AND v.is_active = TRUE
         WHERE dp.user_id = $1`,
        [user.id]
      );
      const dp = dpRes.rows[0];
      if (!dp || dp.approval_status !== 'approved') {
        const err = new Error('Solo conductores aprobados pueden aceptar viajes.');
        err.status = 403;
        throw err;
      }
      if (!dp.is_online) {
        const err = new Error('Debes activar tu disponibilidad ("En el ruedo") para aceptar viajes.');
        err.status = 409;
        throw err;
      }
      if (!dp.vehicle_id) {
        const err = new Error('Debes tener un vehículo registrado para aceptar viajes.');
        err.status = 422;
        throw err;
      }

      const busyRes = await client.query(
        `SELECT id FROM trips WHERE driver_id = $1 AND status IN ('accepted', 'in_progress') LIMIT 1`,
        [user.id]
      );
      if (busyRes.rows.length > 0) {
        const err = new Error('Ya tienes un viaje asignado o en curso.');
        err.status = 409;
        throw err;
      }

      const tripRes = await client.query(`SELECT * FROM trips WHERE id = $1 FOR UPDATE`, [tripId]);
      if (tripRes.rows.length === 0) {
        const err = new Error('Viaje no encontrado');
        err.status = 404;
        throw err;
      }
      const existing = tripRes.rows[0];
      assertTransition(existing.status, 'accepted');

      const upd = await client.query(
        `UPDATE trips
         SET status = 'accepted',
             driver_id = $1,
             vehicle_id = $2,
             payment_method = 'pago_movil',
             pago_movil_dismissed = FALSE,
             accepted_at = NOW()
         WHERE id = $3
         RETURNING *`,
        [user.id, dp.vehicle_id, tripId]
      );
      const acceptedRow = {
        ...upd.rows[0],
        driver_name: dp.driver_name,
        driver_phone: dp.driver_phone,
        vehicle_plate: dp.vehicle_plate,
        vehicle_brand: dp.vehicle_brand,
        vehicle_model: dp.vehicle_model,
        vehicle_color: dp.vehicle_color,
        driver_pago_movil_bank: dp.pago_movil_bank,
        driver_pago_movil_phone: dp.pago_movil_phone,
        driver_pago_movil_cedula: dp.pago_movil_cedula,
      };
      acceptedRow.driver_pago_movil = buildDriverPagoMovil(acceptedRow);
      return acceptedRow;
    });

    if (realtimeEmitter) {
      realtimeEmitter.emitTripStatus(trip);
      realtimeEmitter.emitTripPagoMovil?.(trip);
    }
    return trip;
  },

  /**
   * CU-11: Rechazar solicitud (mantiene estado requested para otros conductores)
   */
  async rejectTrip(user, tripId) {
    return withTransaction(async (client) => {
      const tripRes = await client.query(`SELECT id, status FROM trips WHERE id = $1`, [tripId]);
      if (tripRes.rows.length === 0) {
        const err = new Error('Viaje no encontrado');
        err.status = 404;
        throw err;
      }
      if (tripRes.rows[0].status !== 'requested') {
        const err = new Error('Solo se pueden rechazar solicitudes en estado requested');
        err.status = 409;
        throw err;
      }
      return { trip_id: tripId, status: 'requested', message: 'Solicitud omitida; sigue disponible para otros choferes.' };
    });
  },

  /**
   * CU-12: Iniciar viaje (accepted -> in_progress)
   */
  async startTrip(user, tripId) {
    const trip = await withTransaction(async (client) => {
      const tripRes = await client.query(`SELECT * FROM trips WHERE id = $1 FOR UPDATE`, [tripId]);
      if (tripRes.rows.length === 0) {
        const err = new Error('Viaje no encontrado');
        err.status = 404;
        throw err;
      }
      const existing = tripRes.rows[0];
      if (existing.driver_id !== user.id) {
        const err = new Error('Solo el conductor asignado puede iniciar este viaje.');
        err.status = 403;
        throw err;
      }
      assertTransition(existing.status, 'in_progress');

      const upd = await client.query(
        `UPDATE trips SET status = 'in_progress', started_at = NOW() WHERE id = $1 RETURNING *`,
        [tripId]
      );
      return upd.rows[0];
    });

    if (realtimeEmitter) {
      realtimeEmitter.emitTripStatus(trip);
    }
    return trip;
  },

  /**
   * CU-12: Completar viaje (in_progress -> completed)
   * Llama a Python para calcular distancia real recorrida y tarifa final (USD + Bs).
   */
  async completeTrip(user, tripId) {
    const existing = await withTransaction(async (client) => {
      const tripRes = await client.query(`SELECT * FROM trips WHERE id = $1`, [tripId]);
      if (tripRes.rows.length === 0) {
        const err = new Error('Viaje no encontrado');
        err.status = 404;
        throw err;
      }
      const row = tripRes.rows[0];
      if (row.driver_id !== user.id) {
        const err = new Error('Solo el conductor asignado puede completar este viaje.');
        err.status = 403;
        throw err;
      }
      assertTransition(row.status, 'completed');
      return row;
    });

    const summary = await pythonClient.finalizeTripTelemetry({
      trip_id: existing.id,
      vehicle_category: existing.vehicle_category,
      estimated_distance_km: Number(existing.estimated_distance_km),
      estimated_fare_usd: Number(existing.estimated_fare_usd),
      exchange_rate_bcv: Number(existing.exchange_rate_bcv),
    });

    const trip = await withTransaction(async (client) => {
      const upd = await client.query(
        `UPDATE trips
         SET status = 'completed',
             actual_distance_km = $1,
             final_fare_usd = $2,
             final_fare_ves = $3,
             exchange_rate_bcv = $4,
             completed_at = NOW()
         WHERE id = $5 AND status = 'in_progress'
         RETURNING *`,
        [
          Number(summary.actual_distance_km),
          Number(summary.final_fare_usd),
          Number(summary.final_fare_ves),
          Number(summary.exchange_rate_bcv || existing.exchange_rate_bcv),
          tripId,
        ]
      );
      return upd.rows[0];
    });

    if (realtimeEmitter) {
      realtimeEmitter.emitTripStatus(trip);
      realtimeEmitter.emitTripArrived?.(trip);
    }
    return { trip, summary };
  },

  /**
   * Cambio de ruta / destino en viaje activo (requested, accepted o in_progress)
   * Recotiza en Python y notifica por WSS al pasajero, chofer y Central Admin.
   */
  async updateTripRoute(user, bearerToken, tripId, body = {}) {
    const {
      destination_address,
      destination_lat,
      destination_lng,
    } = body;

    if (!destination_address || destination_lat === undefined || destination_lng === undefined) {
      const err = new Error('destination_address, destination_lat y destination_lng son obligatorios');
      err.status = 422;
      throw err;
    }

    const cleanAddr = String(destination_address).trim();
    const dLat = Number(destination_lat);
    const dLng = Number(destination_lng);
    assertVenezuelaCoordinates(dLat, dLng, 'coordenadas de nuevo destino');

    const existing = await withTransaction(async (client) => {
      const tripRes = await client.query(`SELECT * FROM trips WHERE id = $1`, [tripId]);
      if (tripRes.rows.length === 0) {
        const err = new Error('Viaje no encontrado');
        err.status = 404;
        throw err;
      }
      const row = tripRes.rows[0];
      const isOwner = row.passenger_id === user.id || user.role === 'admin';
      if (!isOwner) {
        const err = new Error('Solo el pasajero del viaje o un administrador puede cambiar la ruta.');
        err.status = 403;
        throw err;
      }
      if (!['requested', 'accepted', 'in_progress'].includes(row.status)) {
        const err = new Error('Solo se puede cambiar la ruta de un viaje activo.');
        err.status = 409;
        err.code = 'INVALID_STATE_FOR_ROUTE_CHANGE';
        throw err;
      }
      return row;
    });

    const quote = await pythonClient.quoteFare(
      {
        origin_lat: Number(existing.origin_lat),
        origin_lng: Number(existing.origin_lng),
        destination_lat: dLat,
        destination_lng: dLng,
        origin_address: existing.origin_address,
        destination_address: cleanAddr,
        vehicle_category: existing.vehicle_category || 'standard',
      },
      bearerToken
    );

    const updatedTrip = await withTransaction(async (client) => {
      const upd = await client.query(
        `UPDATE trips
         SET destination_address = $1,
             destination_lat = $2,
             destination_lng = $3,
             estimated_distance_km = $4,
             estimated_duration_min = $5,
             estimated_fare_usd = $6,
             estimated_fare_ves = $7,
             exchange_rate_bcv = $8,
             updated_at = NOW()
         WHERE id = $9 AND status IN ('requested', 'accepted', 'in_progress')
         RETURNING *`,
        [
          cleanAddr.slice(0, 255),
          dLat,
          dLng,
          Number(quote.distance_km || existing.estimated_distance_km || 0),
          Number(quote.duration_min || existing.estimated_duration_min || 5),
          Number(quote.estimated_fare_usd || existing.estimated_fare_usd || 2.5),
          Number(quote.estimated_fare_ves || existing.estimated_fare_ves || 117.5),
          Number(quote.exchange_rate_bcv || existing.exchange_rate_bcv || 47.0),
          tripId,
        ]
      );
      if (upd.rows.length === 0) {
        const err = new Error('Solo se puede cambiar la ruta de un viaje activo.');
        err.status = 409;
        throw err;
      }
      return upd.rows[0];
    });

    if (realtimeEmitter) {
      realtimeEmitter.emitTripStatus(updatedTrip);
    }
    return { trip: updatedTrip, quote };
  },

  /**
   * CU-06: Cancelar viaje activo (requested, accepted o in_progress)
   */
  async cancelTrip(user, tripId, reason = '') {
    const trip = await withTransaction(async (client) => {
      const tripRes = await client.query(`SELECT * FROM trips WHERE id = $1 FOR UPDATE`, [tripId]);
      if (tripRes.rows.length === 0) {
        const err = new Error('Viaje no encontrado');
        err.status = 404;
        throw err;
      }
      const existing = tripRes.rows[0];
      const isOwner = existing.passenger_id === user.id || user.role === 'admin';
      if (!isOwner) {
        const err = new Error('Solo el pasajero del viaje o un administrador puede cancelarlo.');
        err.status = 403;
        throw err;
      }
      assertTransition(existing.status, 'cancelled');

      const upd = await client.query(
        `UPDATE trips
         SET status = 'cancelled',
             cancel_reason = $1,
             cancelled_by = $2,
             cancelled_at = NOW()
         WHERE id = $3
         RETURNING *`,
        [reason ? reason.trim().slice(0, 250) : 'Cancelado por el pasajero', user.id, tripId]
      );
      return upd.rows[0];
    });

    if (realtimeEmitter) {
      realtimeEmitter.emitTripStatus(trip);
    }
    return trip;
  },

  /**
   * CU-07: Calificar conductor (1–5) al finalizar el viaje (trip_id único)
   */
  async rateTrip(user, tripId, { score, comment = '' }) {
    const numericScore = Number(score);
    if (!Number.isInteger(numericScore) || numericScore < 1 || numericScore > 5) {
      const err = new Error('La calificación (score) debe ser un entero entre 1 y 5.');
      err.status = 422;
      throw err;
    }

    return withTransaction(async (client) => {
      const tripRes = await client.query(`SELECT * FROM trips WHERE id = $1`, [tripId]);
      if (tripRes.rows.length === 0) {
        const err = new Error('Viaje no encontrado');
        err.status = 404;
        throw err;
      }
      const trip = tripRes.rows[0];
      if (trip.passenger_id !== user.id) {
        const err = new Error('Solo el pasajero del viaje puede calificar al conductor.');
        err.status = 403;
        throw err;
      }
      if (trip.status !== 'completed' || !trip.driver_id) {
        const err = new Error('Solo se pueden calificar viajes completados.');
        err.status = 409;
        throw err;
      }

      const ratingRes = await client.query(
        `INSERT INTO ratings (trip_id, passenger_id, driver_id, score, comment)
         VALUES ($1, $2, $3, $4, $5)
         RETURNING *`,
        [tripId, user.id, trip.driver_id, numericScore, comment ? comment.trim().slice(0, 500) : null]
      );

      await client.query(
        `UPDATE driver_profiles
         SET rating_avg = sub.avg_score,
             rating_count = sub.total_count
         FROM (
            SELECT ROUND(AVG(score)::numeric, 2) AS avg_score, COUNT(*)::int AS total_count
            FROM ratings
            WHERE driver_id = $1
         ) sub
         WHERE driver_profiles.user_id = $1`,
        [trip.driver_id]
      );

      return ratingRes.rows[0];
    });
  },

  /**
   * CU-08: Historial de viajes filtrado por rol
   */
  async getTripHistory(user, { status, limit = 50 } = {}) {
    const safeLimit = Math.min(Math.max(Number(limit) || 50, 1), 100);
    return withTransaction(async (client) => {
      const params = [];
      const conditions = [];

      if (user.role === 'passenger') {
        params.push(user.id);
        conditions.push(`t.passenger_id = $${params.length}`);
      } else if (user.role === 'driver') {
        params.push(user.id);
        conditions.push(`t.driver_id = $${params.length}`);
      }

      if (status) {
        params.push(status);
        conditions.push(`t.status = $${params.length}`);
      }

      const whereClause = conditions.length > 0 ? `WHERE ${conditions.join(' AND ')}` : '';
      params.push(safeLimit);

      const res = await client.query(
        `SELECT t.*,
                p.full_name AS passenger_name, p.phone AS passenger_phone,
                d.full_name AS driver_name, d.phone AS driver_phone,
                v.plate AS vehicle_plate, v.brand AS vehicle_brand, v.model AS vehicle_model, v.color AS vehicle_color,
                r.score AS rating_score, r.comment AS rating_comment
         FROM trips t
         JOIN users p ON p.id = t.passenger_id
         LEFT JOIN users d ON d.id = t.driver_id
         LEFT JOIN vehicles v ON v.id = t.vehicle_id
         LEFT JOIN ratings r ON r.trip_id = t.id
         ${whereClause}
         ORDER BY t.created_at DESC
         LIMIT $${params.length}`,
        params
      );
      return res.rows;
    });
  },

  /**
   * Obtener detalle de un viaje + última posición en Redis
   */
  async getTripById(user, tripId) {
    const trip = await withTransaction(async (client) => {
      const res = await client.query(
        `SELECT t.*,
                p.full_name AS passenger_name, p.phone AS passenger_phone,
                d.full_name AS driver_name, d.phone AS driver_phone,
                dp.rating_avg AS driver_rating_avg,
                dp.pago_movil_bank AS driver_pago_movil_bank,
                dp.pago_movil_phone AS driver_pago_movil_phone,
                dp.pago_movil_cedula AS driver_pago_movil_cedula,
                v.plate AS vehicle_plate, v.brand AS vehicle_brand, v.model AS vehicle_model, v.color AS vehicle_color, v.year AS vehicle_year,
                r.score AS rating_score, r.comment AS rating_comment
         FROM trips t
         JOIN users p ON p.id = t.passenger_id
         LEFT JOIN users d ON d.id = t.driver_id
         LEFT JOIN driver_profiles dp ON dp.user_id = t.driver_id
         LEFT JOIN vehicles v ON v.id = t.vehicle_id
         LEFT JOIN ratings r ON r.trip_id = t.id
         WHERE t.id = $1`,
        [tripId]
      );
      if (res.rows.length === 0) {
        const err = new Error('Viaje no encontrado');
        err.status = 404;
        throw err;
      }
      const row = res.rows[0];
      if (
        user.role !== 'admin' &&
        row.passenger_id !== user.id &&
        row.driver_id !== user.id &&
        !(user.role === 'driver' && row.status === 'requested')
      ) {
        const err = new Error('No tienes permiso para ver este viaje.');
        err.status = 403;
        throw err;
      }
      row.driver_pago_movil = buildDriverPagoMovil(row);
      return row;
    });

    const lastPosition = trip.driver_id
      ? await redisStore.getDriverLastPosition(trip.driver_id)
      : null;
    return { trip, last_position: lastPosition };
  },

  /**
   * Viaje activo actual del pasajero o conductor
   */
  async getCurrentActiveTrip(user) {
    const trip = await withTransaction(async (client) => {
      const col = user.role === 'driver' ? 't.driver_id' : 't.passenger_id';
      const res = await client.query(
        `SELECT t.*,
                p.full_name AS passenger_name, p.phone AS passenger_phone,
                d.full_name AS driver_name, d.phone AS driver_phone,
                dp.rating_avg AS driver_rating_avg,
                dp.pago_movil_bank AS driver_pago_movil_bank,
                dp.pago_movil_phone AS driver_pago_movil_phone,
                dp.pago_movil_cedula AS driver_pago_movil_cedula,
                v.plate AS vehicle_plate, v.brand AS vehicle_brand, v.model AS vehicle_model, v.color AS vehicle_color
         FROM trips t
         JOIN users p ON p.id = t.passenger_id
         LEFT JOIN users d ON d.id = t.driver_id
         LEFT JOIN driver_profiles dp ON dp.user_id = t.driver_id
         LEFT JOIN vehicles v ON v.id = t.vehicle_id
         WHERE ${col} = $1 AND t.status IN ('requested', 'accepted', 'in_progress')
         ORDER BY t.created_at DESC
         LIMIT 1`,
        [user.id]
      );
      const row = res.rows[0] || null;
      if (row) row.driver_pago_movil = buildDriverPagoMovil(row);
      return row;
    });

    if (!trip) return { trip: null, last_position: null };
    const lastPosition = trip.driver_id
      ? await redisStore.getDriverLastPosition(trip.driver_id)
      : null;
    return { trip, last_position: lastPosition };
  },

  /**
   * Cambiar método de pago del viaje (ej. cancelar mensaje de Pago Móvil indicando pago en efectivo)
   */
  async updateTripPaymentMethod(user, tripId, { payment_method }) {
    const method = String(payment_method || '').trim().toLowerCase();
    if (!['cash', 'pago_movil'].includes(method)) {
      const err = new Error('payment_method inválido (permitidos: cash, pago_movil)');
      err.status = 422;
      throw err;
    }

    const updated = await withTransaction(async (client) => {
      const tripRes = await client.query(`SELECT * FROM trips WHERE id = $1 FOR UPDATE`, [tripId]);
      if (tripRes.rows.length === 0) {
        const err = new Error('Viaje no encontrado');
        err.status = 404;
        throw err;
      }
      const row = tripRes.rows[0];
      if (row.passenger_id !== user.id) {
        const err = new Error('Solo el pasajero de este viaje puede cambiar el método de pago.');
        err.status = 403;
        throw err;
      }
      if (!['requested', 'accepted', 'in_progress'].includes(row.status)) {
        const err = new Error('No se puede cambiar el método de pago de un viaje finalizado.');
        err.status = 409;
        throw err;
      }

      const upd = await client.query(
        `UPDATE trips
         SET payment_method = $1,
             pago_movil_dismissed = $2,
             updated_at = NOW()
         WHERE id = $3
         RETURNING *`,
        [method, method === 'cash', tripId]
      );
      return upd.rows[0];
    });

    if (realtimeEmitter) {
      realtimeEmitter.emitTripPaymentMethod?.(updated);
    }

    return {
      trip: updated,
      payment_method: updated.payment_method,
      pago_movil_dismissed: Boolean(updated.pago_movil_dismissed),
    };
  },

  /**
   * CU-16: Viajes activos para el mapa en vivo del Administrador
   */
  async listActiveTripsForAdmin() {
    const trips = await withTransaction(async (client) => {
      const res = await client.query(
        `SELECT t.*,
                p.full_name AS passenger_name,
                d.full_name AS driver_name,
                v.plate AS vehicle_plate, v.brand AS vehicle_brand, v.model AS vehicle_model,
                v.category AS vehicle_category, v.color AS vehicle_color,
                tp.lat AS tp_lat, tp.lng AS tp_lng, tp.speed_kmh AS tp_speed_kmh,
                tp.heading AS tp_heading, tp.recorded_at AS tp_recorded_at
         FROM trips t
         JOIN users p ON p.id = t.passenger_id
         LEFT JOIN users d ON d.id = t.driver_id
         LEFT JOIN vehicles v ON v.id = t.vehicle_id
         LEFT JOIN LATERAL (
           SELECT lat, lng, speed_kmh, heading, recorded_at
           FROM telemetry_points
           WHERE trip_id = t.id
              OR (t.driver_id IS NOT NULL AND driver_id = t.driver_id)
           ORDER BY recorded_at DESC
           LIMIT 1
         ) tp ON TRUE
         WHERE t.status IN ('requested', 'accepted', 'in_progress')
         ORDER BY t.updated_at DESC`
      );
      return res.rows;
    });

    const enriched = await Promise.all(
      trips.map(async (t) => {
        const livePos = t.driver_id ? await redisStore.getDriverLastPosition(t.driver_id) : null;
        let lastPosition = null;
        if (livePos && livePos.lat != null && livePos.lng != null) {
          lastPosition = {
            lat: Number(livePos.lat),
            lng: Number(livePos.lng),
            speed_kmh: Number(livePos.speed_kmh || 0),
            heading: Number(livePos.heading || 0),
            recorded_at: livePos.recorded_at || null,
            source: 'live_gps',
          };
        } else if (t.tp_lat != null && t.tp_lng != null) {
          lastPosition = {
            lat: Number(t.tp_lat),
            lng: Number(t.tp_lng),
            speed_kmh: Number(t.tp_speed_kmh || 0),
            heading: Number(t.tp_heading || 0),
            recorded_at: t.tp_recorded_at || null,
            source: 'last_telemetry',
          };
        }

        const {
          tp_lat: _1,
          tp_lng: _2,
          tp_speed_kmh: _3,
          tp_heading: _4,
          tp_recorded_at: _5,
          ...cleanTrip
        } = t;

        return {
          ...cleanTrip,
          origin_lat: t.origin_lat != null ? Number(t.origin_lat) : null,
          origin_lng: t.origin_lng != null ? Number(t.origin_lng) : null,
          destination_lat: t.destination_lat != null ? Number(t.destination_lat) : null,
          destination_lng: t.destination_lng != null ? Number(t.destination_lng) : null,
          last_position: lastPosition,
        };
      })
    );
    return enriched;
  },
};
