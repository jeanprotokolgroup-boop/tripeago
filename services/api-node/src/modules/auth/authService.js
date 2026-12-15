import bcrypt from 'bcryptjs';
import jwt from 'jsonwebtoken';
import { env } from '../../config/env.js';
import { withTransaction } from '../../db/pool.js';
import { redisStore } from '../../store/redisStore.js';

let authRealtimeEmitter = null;

export function bindAuthRealtimeEmitter(emitter) {
  authRealtimeEmitter = emitter;
}

const BASE_ZONE_ANCHORS = [
  { lat: 8.2974, lng: -62.7421, zone_label: 'C.C. Orinokia Mall, Alta Vista' },
  { lat: 8.2948, lng: -62.7359, zone_label: 'C.C. Alta Vista II, Puerto Ordaz' },
  { lat: 8.2885, lng: -62.7604, zone_label: 'Aeropuerto Manuel Carlos Piar' },
  { lat: 8.2798, lng: -62.7634, zone_label: 'Unare II, Puerto Ordaz' },
  { lat: 8.3016, lng: -62.7285, zone_label: 'Villa Colombia, Puerto Ordaz' },
  { lat: 8.3522, lng: -62.6686, zone_label: 'Centro de San Félix' },
];

function pickBaseZoneAnchor(userId) {
  const str = String(userId || '');
  let hash = 0;
  for (let i = 0; i < str.length; i += 1) {
    hash = (hash * 31 + str.charCodeAt(i)) >>> 0;
  }
  return BASE_ZONE_ANCHORS[hash % BASE_ZONE_ANCHORS.length];
}

function normalizeAndValidateAvatarUrl(avatar_url) {
  if (avatar_url === undefined || avatar_url === null) {
    return undefined;
  }
  const cleanAvatar = typeof avatar_url === 'string' ? avatar_url.trim() : '';
  if (cleanAvatar === '') {
    return null;
  }
  const validPrefix = /^data:image\/(jpeg|jpg|png|webp|svg\+xml);base64,[A-Za-z0-9+/=]+$/i.test(cleanAvatar);
  if (!validPrefix || cleanAvatar.length > 220000) {
    const err = new Error('Imagen de perfil inválida o supera el tamaño máximo permitido (150 KB).');
    err.status = 422;
    throw err;
  }
  if (cleanAvatar.toLowerCase().startsWith('data:image/svg+xml;base64,')) {
    const decoded = Buffer.from(cleanAvatar.split(',')[1], 'base64').toString('utf8');
    if (/<script|\bon[a-z]+\s*=|javascript:/i.test(decoded)) {
      const err = new Error('Contenido SVG no permitido.');
      err.status = 422;
      throw err;
    }
  }
  return cleanAvatar;
}

export const authService = {
  issueJwt(user) {
    return jwt.sign(
      {
        sub: user.id,
        role: user.role,
        email: user.email,
        full_name: user.full_name,
      },
      env.jwtSecret,
      { expiresIn: env.jwtExpiresIn }
    );
  },

  issueSocketToken(user) {
    const token = jwt.sign(
      {
        sub: user.id,
        role: user.role,
        full_name: user.fullName,
        purpose: 'wss',
      },
      env.socketTokenSecret,
      { expiresIn: env.socketTokenTtlSeconds }
    );
    return {
      socket_token: token,
      expires_in: env.socketTokenTtlSeconds,
    };
  },

  /**
   * CU-01: Registro de usuario (passenger o driver; driver inicia en pending)
   */
  async register({ email, password, full_name, phone, role = 'passenger', license_number }) {
    if (!email || !password || !full_name) {
      const err = new Error('email, password y full_name son obligatorios');
      err.status = 422;
      throw err;
    }
    if (password.length < 6) {
      const err = new Error('La contraseña debe tener al menos 6 caracteres');
      err.status = 422;
      throw err;
    }
    if (!['passenger', 'driver'].includes(role)) {
      const err = new Error('Rol de registro permitido: passenger o driver');
      err.status = 422;
      throw err;
    }
    if (role === 'driver' && !license_number) {
      const err = new Error('license_number es obligatorio para registrar un conductor');
      err.status = 422;
      throw err;
    }

    const normalizedEmail = email.trim().toLowerCase();
    const passwordHash = await bcrypt.hash(password, 10);

    const created = await withTransaction(async (client) => {
      const userRes = await client.query(
        `INSERT INTO users (email, password_hash, full_name, phone, role)
         VALUES ($1, $2, $3, $4, $5)
         RETURNING id, email, full_name, phone, role, avatar_url, is_active, created_at`,
        [normalizedEmail, passwordHash, full_name.trim(), phone || null, role]
      );
      const user = userRes.rows[0];

      let driverProfile = null;
      if (role === 'driver') {
        const dpRes = await client.query(
          `INSERT INTO driver_profiles (user_id, license_number, approval_status, is_online)
           VALUES ($1, $2, 'pending', FALSE)
           RETURNING id, license_number, approval_status, is_online, rating_avg, rating_count`,
          [user.id, license_number.trim()]
        );
        driverProfile = dpRes.rows[0];
      }

      return { user, driverProfile };
    });

    const token = this.issueJwt(created.user);
    return {
      token,
      user: created.user,
      driver_profile: created.driverProfile,
    };
  },

  /**
   * CU-01: Inicio de sesión con rate limit en Redis (TTL) + bcrypt + JWT
   */
  async login({ email, password }) {
    if (!email || !password) {
      const err = new Error('email y password son requeridos');
      err.status = 422;
      throw err;
    }

    const normalizedEmail = email.trim().toLowerCase();

    const attempts = await redisStore.getLoginAttempts(normalizedEmail);
    if (attempts >= env.loginMaxAttempts) {
      const err = new Error('Demasiados intentos fallidos de inicio de sesión. Intenta más tarde.');
      err.status = 429;
      err.code = 'TOO_MANY_LOGIN_ATTEMPTS';
      throw err;
    }

    const result = await withTransaction(async (client) => {
      const userRes = await client.query(
        `SELECT id, email, password_hash, full_name, phone, role, avatar_url, is_active
         FROM users
         WHERE email = $1
         LIMIT 1`,
        [normalizedEmail]
      );
      if (userRes.rows.length === 0) {
        return null;
      }
      const user = userRes.rows[0];
      let driverProfile = null;
      let vehicle = null;
      if (user.role === 'driver') {
        const dpRes = await client.query(
          `SELECT id, license_number, approval_status, is_online, rating_avg, rating_count
           FROM driver_profiles WHERE user_id = $1 LIMIT 1`,
          [user.id]
        );
        driverProfile = dpRes.rows[0] || null;
        if (driverProfile) {
          const vRes = await client.query(
            `SELECT id, plate, brand, model, year, color, category, seats, is_active
             FROM vehicles WHERE driver_profile_id = $1 AND is_active = TRUE LIMIT 1`,
            [driverProfile.id]
          );
          vehicle = vRes.rows[0] || null;
        }
      }
      return { user, driverProfile, vehicle };
    });

    const passwordValid = result ? await bcrypt.compare(password, result.user.password_hash) : false;
    if (!result || !passwordValid) {
      const rate = await redisStore.incrementLoginAttempts(normalizedEmail);
      const err = new Error('Credenciales inválidas');
      err.status = 401;
      err.code = 'INVALID_CREDENTIALS';
      err.details = {
        attempts: rate.count,
        remaining: Math.max(0, env.loginMaxAttempts - rate.count),
      };
      throw err;
    }

    if (!result.user.is_active) {
      const err = new Error('Tu cuenta se encuentra desactivada. Contacta a soporte.');
      err.status = 403;
      err.code = 'USER_INACTIVE';
      throw err;
    }

    await redisStore.clearLoginAttempts(normalizedEmail);

    const { password_hash: _ph, ...safeUser } = result.user;
    const token = this.issueJwt(safeUser);

    return {
      token,
      user: safeUser,
      driver_profile: result.driverProfile,
      vehicle: result.vehicle,
    };
  },

  /**
   * CU-02: Consultar perfil actual
   */
  async getProfile(userId) {
    return withTransaction(async (client) => {
      const userRes = await client.query(
        `SELECT id, email, full_name, phone, role, avatar_url, is_active, created_at
         FROM users
         WHERE id = $1`,
        [userId]
      );
      if (userRes.rows.length === 0) {
        const err = new Error('Usuario no encontrado');
        err.status = 404;
        throw err;
      }
      const user = userRes.rows[0];
      let driverProfile = null;
      let vehicle = null;
      if (user.role === 'driver') {
        const dpRes = await client.query(
          `SELECT id, license_number, approval_status, is_online, rating_avg, rating_count, approved_at
           FROM driver_profiles WHERE user_id = $1`,
          [userId]
        );
        driverProfile = dpRes.rows[0] || null;
        if (driverProfile) {
          const vRes = await client.query(
            `SELECT id, plate, brand, model, year, color, category, seats, is_active
             FROM vehicles WHERE driver_profile_id = $1 ORDER BY created_at DESC LIMIT 1`,
            [driverProfile.id]
          );
          vehicle = vRes.rows[0] || null;
        }
      }
      return { user, driver_profile: driverProfile, vehicle };
    });
  },

  /**
   * CU-02: Actualizar perfil de usuario (incluye foto de perfil o avatar generado)
   */
  async updateProfile(userId, { full_name, phone, password, avatar_url }) {
    return withTransaction(async (client) => {
      const fields = [];
      const values = [];
      let idx = 1;

      if (full_name && full_name.trim().length > 0) {
        fields.push(`full_name = $${idx++}`);
        values.push(full_name.trim());
      }
      if (phone !== undefined) {
        fields.push(`phone = $${idx++}`);
        values.push(phone ? phone.trim() : null);
      }
      if (password && password.length >= 6) {
        const hash = await bcrypt.hash(password, 10);
        fields.push(`password_hash = $${idx++}`);
        values.push(hash);
      }
      if (avatar_url !== undefined) {
        const validatedAvatar = normalizeAndValidateAvatarUrl(avatar_url);
        fields.push(`avatar_url = $${idx++}`);
        values.push(validatedAvatar);
      }
      if (fields.length === 0) {
        const err = new Error('No se enviaron campos válidos para actualizar');
        err.status = 422;
        throw err;
      }

      values.push(userId);
      const res = await client.query(
        `UPDATE users SET ${fields.join(', ')}
         WHERE id = $${idx}
         RETURNING id, email, full_name, phone, role, avatar_url, is_active, updated_at`,
        values
      );
      return res.rows[0];
    });
  },

  /**
   * CU-09: Registrar o actualizar vehículo del conductor (placa única).
   * Si cambia el tipo de vehículo (category) o datos críticos (placa/marca/modelo),
   * suspende automáticamente el estatus del conductor a 'pending' y alerta a Central Admin.
   */
  async upsertDriverVehicle(userId, { plate, brand, model, year, color, category = 'standard', seats = 4 }) {
    if (!plate || !brand || !model || !year || !color) {
      const err = new Error('plate, brand, model, year y color son obligatorios');
      err.status = 422;
      throw err;
    }
    const normalizedPlate = plate.trim().toUpperCase();
    const cleanBrand = brand.trim();
    const cleanModel = model.trim();
    const cleanColor = color.trim();

    const result = await withTransaction(async (client) => {
      const dpRes = await client.query(
        `SELECT dp.id, dp.user_id, dp.license_number, dp.approval_status, dp.is_online,
                dp.rating_avg, dp.rating_count, u.full_name, u.email
         FROM driver_profiles dp
         JOIN users u ON u.id = dp.user_id
         WHERE dp.user_id = $1
         FOR UPDATE OF dp`,
        [userId]
      );
      if (dpRes.rows.length === 0) {
        const err = new Error('Perfil de conductor no encontrado');
        err.status = 404;
        throw err;
      }
      const dp = dpRes.rows[0];
      const driverProfileId = dp.id;

      const activeTripRes = await client.query(
        `SELECT id FROM trips WHERE driver_id = $1 AND status IN ('accepted', 'in_progress') LIMIT 1`,
        [userId]
      );
      if (activeTripRes.rows.length > 0) {
        const err = new Error('No puedes cambiar el tipo de vehículo mientras tienes una carrerita activa.');
        err.status = 409;
        throw err;
      }

      const existingRes = await client.query(
        `SELECT * FROM vehicles WHERE driver_profile_id = $1 ORDER BY created_at DESC LIMIT 1`,
        [driverProfileId]
      );
      const existing = existingRes.rows[0] || null;
      const previousCategory = existing?.category || null;
      const requiresApproval = !existing
        || existing.category !== category
        || existing.plate !== normalizedPlate
        || existing.brand !== cleanBrand
        || existing.model !== cleanModel;

      let vehicle;
      if (existing) {
        const upd = await client.query(
          `UPDATE vehicles
           SET plate = $1, brand = $2, model = $3, year = $4, color = $5, category = $6, seats = $7, is_active = TRUE
           WHERE id = $8
           RETURNING *`,
          [normalizedPlate, cleanBrand, cleanModel, Number(year), cleanColor, category, Number(seats), existing.id]
        );
        vehicle = upd.rows[0];
      } else {
        const ins = await client.query(
          `INSERT INTO vehicles (driver_profile_id, plate, brand, model, year, color, category, seats)
           VALUES ($1, $2, $3, $4, $5, $6, $7, $8)
           RETURNING *`,
          [driverProfileId, normalizedPlate, cleanBrand, cleanModel, Number(year), cleanColor, category, Number(seats)]
        );
        vehicle = ins.rows[0];
      }

      let updatedProfile = {
        id: dp.id,
        user_id: dp.user_id,
        license_number: dp.license_number,
        approval_status: dp.approval_status,
        is_online: dp.is_online,
        rating_avg: dp.rating_avg,
        rating_count: dp.rating_count,
      };

      if (requiresApproval) {
        const dpUpd = await client.query(
          `UPDATE driver_profiles
           SET approval_status = 'pending',
               is_online = FALSE,
               approved_by = NULL,
               approved_at = NULL,
               updated_at = NOW()
           WHERE id = $1
           RETURNING id, user_id, license_number, approval_status, is_online, rating_avg, rating_count, updated_at`,
          [driverProfileId]
        );
        updatedProfile = dpUpd.rows[0];
      }

      return {
        vehicle,
        driver_profile: updatedProfile,
        suspended_for_approval: requiresApproval,
        previous_category: previousCategory,
        driver_name: dp.full_name,
        license_number: dp.license_number,
      };
    });

    if (result.suspended_for_approval && authRealtimeEmitter) {
      authRealtimeEmitter.emitDriverAvailability?.({
        driver_id: userId,
        is_online: false,
      });
      authRealtimeEmitter.emitDriverVehicleApprovalAlert?.({
        driver_id: userId,
        driver_name: result.driver_name,
        license_number: result.license_number,
        previous_category: result.previous_category,
        category,
        plate: normalizedPlate,
        brand: cleanBrand,
        model: cleanModel,
        year: Number(year),
        color: cleanColor,
      });
    }

    return result;
  },

  /**
   * CU-14: Listar usuarios (Admin)
   */
  async listUsers({ role } = {}) {
    return withTransaction(async (client) => {
      const params = [];
      let where = '';
      if (role) {
        params.push(role);
        where = 'WHERE u.role = $1';
      }
      const res = await client.query(
        `SELECT u.id, u.email, u.full_name, u.phone, u.role, u.avatar_url, u.is_active, u.created_at,
                dp.approval_status, dp.is_online, dp.rating_avg
         FROM users u
         LEFT JOIN driver_profiles dp ON dp.user_id = u.id
         ${where}
         ORDER BY u.created_at DESC`,
        params
      );
      return res.rows;
    });
  },

  /**
   * CU-14 / CU-15: Crear nuevo usuario (administrador, conductor con licencia/vehículo o pasajero) desde Admin
   */
  async createUserByAdmin(
    {
      email,
      password,
      full_name,
      phone,
      role = 'admin',
      license_number,
      approval_status = 'approved',
      avatar_url,
      plate,
      brand,
      model,
      year,
      color,
      category = 'standard',
      seats = 4,
    }
  ) {
    if (!email || !password || !full_name) {
      const err = new Error('email, password y full_name son obligatorios');
      err.status = 422;
      throw err;
    }
    if (password.length < 6) {
      const err = new Error('La contraseña debe tener al menos 6 caracteres');
      err.status = 422;
      throw err;
    }
    if (!['admin', 'passenger', 'driver'].includes(role)) {
      const err = new Error('Rol inválido. Permitidos: admin, passenger, driver');
      err.status = 422;
      throw err;
    }

    const validatedAvatar = normalizeAndValidateAvatarUrl(avatar_url);
    const safeApproval = ['approved', 'pending'].includes(approval_status) ? approval_status : 'approved';
    const normalizedEmail = email.trim().toLowerCase();
    const passwordHash = await bcrypt.hash(password, 10);

    return withTransaction(async (client) => {
      const userRes = await client.query(
        `INSERT INTO users (email, password_hash, full_name, phone, role, avatar_url, is_active)
         VALUES ($1, $2, $3, $4, $5, $6, TRUE)
         RETURNING id, email, full_name, phone, role, avatar_url, is_active, created_at`,
        [
          normalizedEmail,
          passwordHash,
          full_name.trim(),
          phone ? phone.trim() : null,
          role,
          validatedAvatar ?? null,
        ]
      );
      const user = userRes.rows[0];

      if (role === 'driver') {
        const dpRes = await client.query(
          `INSERT INTO driver_profiles (user_id, license_number, approval_status, is_online)
           VALUES ($1, $2, $3, FALSE)
           RETURNING id`,
          [user.id, (license_number || `VE-LIC-${Date.now().toString().slice(-6)}`).trim(), safeApproval]
        );
        const driverProfileId = dpRes.rows[0].id;

        const cleanPlate = typeof plate === 'string' ? plate.trim().toUpperCase() : '';
        if (cleanPlate) {
          const safeCategory = ['standard', 'comfort', 'xl', 'moto'].includes(category) ? category : 'standard';
          const safeYear = Number(year) >= 1980 && Number(year) <= 2035 ? Number(year) : 2022;
          const safeSeats = Number(seats) >= 1 && Number(seats) <= 12 ? Number(seats) : (safeCategory === 'moto' ? 1 : 4);
          await client.query(
            `INSERT INTO vehicles (driver_profile_id, plate, brand, model, year, color, category, seats)
             VALUES ($1, $2, $3, $4, $5, $6, $7, $8)`,
            [
              driverProfileId,
              cleanPlate,
              (brand || 'Toyota').trim(),
              (model || 'Corolla').trim(),
              safeYear,
              (color || 'Blanco').trim(),
              safeCategory,
              safeSeats,
            ]
          );
        }
      }

      return user;
    });
  },

  /**
   * CU-14: Activar o desactivar un usuario (Admin)
   */
  async setUserStatus(targetUserId, isActive) {
    return withTransaction(async (client) => {
      const res = await client.query(
        `UPDATE users SET is_active = $1 WHERE id = $2
         RETURNING id, email, full_name, role, is_active, updated_at`,
        [Boolean(isActive), targetUserId]
      );
      if (res.rows.length === 0) {
        const err = new Error('Usuario no encontrado');
        err.status = 404;
        throw err;
      }
      return res.rows[0];
    });
  },

  /**
   * CU-15: Listar conductores con su perfil, vehículo y última ubicación (Admin)
   */
  async listDrivers({ status } = {}) {
    const rows = await withTransaction(async (client) => {
      const params = [];
      let where = '';
      if (status) {
        params.push(status);
        where = 'WHERE dp.approval_status = $1';
      }
      const res = await client.query(
        `SELECT dp.id AS driver_profile_id, u.id AS user_id, u.full_name, u.email, u.phone, u.avatar_url, u.is_active,
                dp.license_number, dp.approval_status, dp.is_online, dp.rating_avg, dp.rating_count, dp.approved_at,
                v.id AS vehicle_id, v.plate, v.brand, v.model, v.year, v.color, v.category,
                tp.lat AS last_tp_lat, tp.lng AS last_tp_lng, tp.speed_kmh AS last_tp_speed_kmh,
                tp.heading AS last_tp_heading, tp.recorded_at AS last_tp_recorded_at,
                lt.lat AS last_trip_lat, lt.lng AS last_trip_lng, lt.updated_at AS last_trip_at
         FROM driver_profiles dp
         JOIN users u ON u.id = dp.user_id
         LEFT JOIN vehicles v ON v.driver_profile_id = dp.id AND v.is_active = TRUE
         LEFT JOIN LATERAL (
           SELECT lat, lng, speed_kmh, heading, recorded_at
           FROM telemetry_points
           WHERE driver_id = u.id
           ORDER BY recorded_at DESC
           LIMIT 1
         ) tp ON TRUE
         LEFT JOIN LATERAL (
           SELECT COALESCE(destination_lat, origin_lat) AS lat,
                  COALESCE(destination_lng, origin_lng) AS lng,
                  updated_at
           FROM trips
           WHERE driver_id = u.id
           ORDER BY updated_at DESC
           LIMIT 1
         ) lt ON TRUE
         ${where}
         ORDER BY dp.created_at DESC`,
        params
      );
      return res.rows;
    });

    return Promise.all(
      rows.map(async (d) => {
        const livePos = await redisStore.getDriverLastPosition(d.user_id);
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
        } else if (d.last_tp_lat != null && d.last_tp_lng != null) {
          lastPosition = {
            lat: Number(d.last_tp_lat),
            lng: Number(d.last_tp_lng),
            speed_kmh: Number(d.last_tp_speed_kmh || 0),
            heading: Number(d.last_tp_heading || 0),
            recorded_at: d.last_tp_recorded_at || null,
            source: 'last_telemetry',
          };
        } else if (d.last_trip_lat != null && d.last_trip_lng != null) {
          lastPosition = {
            lat: Number(d.last_trip_lat),
            lng: Number(d.last_trip_lng),
            speed_kmh: 0,
            heading: 0,
            recorded_at: d.last_trip_at || null,
            source: 'last_trip',
          };
        } else if (d.is_online) {
          const anchor = pickBaseZoneAnchor(d.user_id);
          lastPosition = {
            lat: anchor.lat,
            lng: anchor.lng,
            speed_kmh: 0,
            heading: 0,
            recorded_at: null,
            source: 'base_zone',
            zone_label: anchor.zone_label,
          };
        }

        const {
          last_tp_lat: _1,
          last_tp_lng: _2,
          last_tp_speed_kmh: _3,
          last_tp_heading: _4,
          last_tp_recorded_at: _5,
          last_trip_lat: _6,
          last_trip_lng: _7,
          last_trip_at: _8,
          ...driverClean
        } = d;

        return {
          ...driverClean,
          last_position: lastPosition,
        };
      })
    );
  },

  /**
   * CU-15: Aprobar o rechazar conductor (Admin)
   */
  async setDriverApproval(adminUserId, driverUserId, approvalStatus) {
    if (!['approved', 'rejected', 'pending'].includes(approvalStatus)) {
      const err = new Error('approval_status debe ser approved, rejected o pending');
      err.status = 422;
      throw err;
    }
    return withTransaction(async (client) => {
      const res = await client.query(
        `UPDATE driver_profiles
         SET approval_status = $1::varchar,
             approved_by = CASE WHEN $1::varchar = 'approved' THEN $2::uuid ELSE approved_by END,
             approved_at = CASE WHEN $1::varchar = 'approved' THEN NOW() ELSE NULL END,
             is_online = CASE WHEN $1::varchar <> 'approved' THEN FALSE ELSE is_online END
         WHERE user_id = $3::uuid OR id = $3::uuid
         RETURNING *`,
        [approvalStatus, adminUserId, driverUserId]
      );
      if (res.rows.length === 0) {
        const err = new Error('Perfil de conductor no encontrado');
        err.status = 404;
        throw err;
      }
      return res.rows[0];
    });
  },
};
