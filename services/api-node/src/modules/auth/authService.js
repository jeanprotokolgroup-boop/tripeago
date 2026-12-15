import crypto from 'node:crypto';
import bcrypt from 'bcryptjs';
import jwt from 'jsonwebtoken';
import { env } from '../../config/env.js';
import { withTransaction } from '../../db/pool.js';
import { redisStore } from '../../store/redisStore.js';

let authRealtimeEmitter = null;

export function bindAuthRealtimeEmitter(emitter) {
  authRealtimeEmitter = emitter;
}

function generateSessionId() {
  return crypto.randomBytes(24).toString('hex');
}

function parseJwtTtlSeconds(spec) {
  if (typeof spec === 'number' && Number.isFinite(spec) && spec >= 60) {
    return Math.floor(spec);
  }
  const raw = String(spec || '').trim().toLowerCase();
  if (/^\d+$/.test(raw)) {
    return Math.max(60, Number(raw));
  }
  const m = raw.match(/^(\d+)([smhd])$/);
  if (m) {
    const val = Number(m[1]);
    const mult = m[2] === 's' ? 1 : m[2] === 'm' ? 60 : m[2] === 'h' ? 3600 : 86400;
    return Math.max(60, val * mult);
  }
  return 28800;
}

function roleLabel(role) {
  if (role === 'driver') return 'Conductor';
  if (role === 'admin') return 'Administrador';
  return 'Pasajero';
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
  issueJwt(user, sessionId = null) {
    const sid = sessionId || generateSessionId();
    return jwt.sign(
      {
        sub: user.id,
        role: user.role,
        email: user.email,
        full_name: user.full_name,
        sid,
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
        sid: user.sessionId || '',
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
  async register({ email, password, full_name, phone, role = 'passenger', license_number, ip = null, user_agent = null }) {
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
    const sessionId = generateSessionId();
    const ttlSeconds = parseJwtTtlSeconds(env.jwtExpiresIn);
    const cleanIp = ip ? String(ip).slice(0, 64) : null;
    const cleanUa = user_agent ? String(user_agent).slice(0, 255) : null;

    const created = await withTransaction(async (client) => {
      const userRes = await client.query(
        `INSERT INTO users (
           email, password_hash, full_name, phone, role,
           active_session_id, active_session_started_at, active_session_expires_at,
           active_session_ip, active_session_user_agent
         )
         VALUES ($1, $2, $3, $4, $5, $6, NOW(), NOW() + make_interval(secs => $7::int), $8, $9)
         RETURNING id, email, full_name, phone, role, avatar_url, is_active, created_at`,
        [normalizedEmail, passwordHash, full_name.trim(), phone || null, role, sessionId, ttlSeconds, cleanIp, cleanUa]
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

    await redisStore.invalidateCachedSession(created.user.id);
    const token = this.issueJwt(created.user, sessionId);
    return {
      token,
      session_id: sessionId,
      user: created.user,
      driver_profile: created.driverProfile,
    };
  },

  /**
   * CU-01: Inicio de sesión con rate limit en Redis + bcrypt + JWT + sesión única activa por correo y rol
   */
  async login({
    email,
    password,
    role = '',
    force_session = false,
    replace_session = false,
    ip = null,
    user_agent = null,
  }) {
    if (!email || !password) {
      const err = new Error('email y password son requeridos');
      err.status = 422;
      throw err;
    }

    const normalizedEmail = email.trim().toLowerCase();
    const requestedRole = String(role || '').trim().toLowerCase();
    const forceSession = Boolean(force_session || replace_session);

    const attempts = await redisStore.getLoginAttempts(normalizedEmail);
    if (attempts >= env.loginMaxAttempts) {
      const err = new Error('Demasiados intentos fallidos de inicio de sesión. Intenta más tarde.');
      err.status = 429;
      err.code = 'TOO_MANY_LOGIN_ATTEMPTS';
      throw err;
    }

    const newSessionId = generateSessionId();
    const ttlSeconds = parseJwtTtlSeconds(env.jwtExpiresIn);
    const cleanIp = ip ? String(ip).slice(0, 64) : null;
    const cleanUa = user_agent ? String(user_agent).slice(0, 255) : null;

    const outcome = await withTransaction(async (client) => {
      const userRes = await client.query(
        `SELECT id, email, password_hash, full_name, phone, role, avatar_url, is_active,
                active_session_id, active_session_started_at, active_session_expires_at,
                active_session_ip, active_session_user_agent,
                (active_session_id IS NOT NULL
                 AND active_session_expires_at IS NOT NULL
                 AND active_session_expires_at > NOW()) AS has_active_session
         FROM users
         WHERE LOWER(email) = $1
         LIMIT 1
         FOR UPDATE`,
        [normalizedEmail]
      );

      if (userRes.rows.length === 0) {
        return { status: 'invalid_credentials' };
      }

      const user = userRes.rows[0];
      const passwordValid = await bcrypt.compare(password, user.password_hash);
      if (!passwordValid) {
        return { status: 'invalid_credentials' };
      }

      if (!user.is_active) {
        return { status: 'inactive' };
      }

      if (requestedRole && requestedRole !== String(user.role).toLowerCase()) {
        return { status: 'role_mismatch', user };
      }

      const hasActiveSession = Boolean(user.has_active_session);
      if (hasActiveSession && !forceSession) {
        return { status: 'active_session_exists', user };
      }

      await client.query(
        `UPDATE users
         SET active_session_id = $1,
             active_session_started_at = NOW(),
             active_session_expires_at = NOW() + make_interval(secs => $2::int),
             active_session_ip = $3,
             active_session_user_agent = $4,
             updated_at = NOW()
         WHERE id = $5`,
        [newSessionId, ttlSeconds, cleanIp, cleanUa, user.id]
      );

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

      return {
        status: 'ok',
        replaced: hasActiveSession && forceSession,
        previousSessionId: user.active_session_id,
        user,
        driverProfile,
        vehicle,
      };
    });

    if (outcome.status === 'invalid_credentials') {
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

    if (outcome.status === 'inactive') {
      const err = new Error('Tu cuenta se encuentra desactivada. Contacta a soporte.');
      err.status = 403;
      err.code = 'USER_INACTIVE';
      throw err;
    }

    if (outcome.status === 'role_mismatch') {
      const err = new Error('El rol indicado no coincide con el rol asignado a este correo.');
      err.status = 403;
      err.code = 'ROLE_MISMATCH';
      throw err;
    }

    await redisStore.clearLoginAttempts(normalizedEmail);

    if (outcome.status === 'active_session_exists') {
      const u = outcome.user;
      const rLabel = roleLabel(u.role);
      await redisStore.invalidateCachedSession(userId);
      if (authRealtimeEmitter?.emitSessionEvent) {
        authRealtimeEmitter.emitSessionEvent({
          type: 'duplicate_login_attempt',
          user_id: u.id,
          email: u.email,
          role: u.role,
          role_label: rLabel,
          attempted_ip: cleanIp,
          attempted_at: new Date().toISOString(),
        });
      }
      const err = new Error(
        `Ya existe una sesión activa abierta para ${u.email} (${rLabel}). Cierra la sesión anterior para iniciar una nueva.`
      );
      err.status = 409;
      err.code = 'ACTIVE_SESSION_EXISTS';
      err.alert = {
        type: 'active_session_open',
        title: 'Sesión activa detectada',
        message: `El usuario ${u.email} con rol ${rLabel} ya tiene una sesión abierta en otro navegador o dispositivo.`,
        email: u.email,
        role: u.role,
        role_label: rLabel,
        session_started_at: u.active_session_started_at || null,
        session_expires_at: u.active_session_expires_at || null,
        session_ip: u.active_session_ip || null,
        can_force_replace: true,
      };
      throw err;
    }

    const {
      password_hash: _ph,
      active_session_id: _asid,
      active_session_started_at: _assa,
      active_session_expires_at: _asea,
      active_session_ip: _asip,
      active_session_user_agent: _asua,
      has_active_session: _has,
      ...safeUser
    } = outcome.user;

    await redisStore.invalidateCachedSession(safeUser.id);
    const token = this.issueJwt(safeUser, newSessionId);

    if (outcome.replaced && authRealtimeEmitter?.emitSessionEvent) {
      authRealtimeEmitter.emitSessionEvent({
        type: 'session_revoked',
        user_id: safeUser.id,
        email: safeUser.email,
        role: safeUser.role,
        revoked_session_id: outcome.previousSessionId,
        new_session_id: newSessionId,
      });
    }

    return {
      token,
      session_id: newSessionId,
      replaced_previous_session: Boolean(outcome.replaced),
      user: safeUser,
      driver_profile: outcome.driverProfile,
      vehicle: outcome.vehicle,
    };
  },

  async logout(userId, sessionId) {
    if (userId && sessionId) {
      await withTransaction(async (client) => {
        await client.query(
          `UPDATE users
           SET active_session_id = NULL,
               active_session_started_at = NULL,
               active_session_expires_at = NULL,
               active_session_ip = NULL,
               active_session_user_agent = NULL,
               updated_at = NOW()
           WHERE id = $1 AND active_session_id = $2`,
          [userId, sessionId]
        );
      });
      await redisStore.invalidateCachedSession(userId);
      if (authRealtimeEmitter?.emitSessionEvent) {
        authRealtimeEmitter.emitSessionEvent({
          type: 'session_logged_out',
          user_id: userId,
          revoked_session_id: sessionId,
        });
      }
    }
    return { message: 'Sesión cerrada.' };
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
          `SELECT id, license_number, approval_status, is_online, rating_avg, rating_count, approved_at,
                  pago_movil_bank, pago_movil_phone, pago_movil_cedula, usdt_email, binance_id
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
   * Billetera / Pago Móvil del conductor (persistido en driver_profiles)
   */
  async upsertDriverWallet(userId, { banco, telefono, cedula, usdt_email = null, binance_id = null }) {
    const cleanBank = String(banco || '').trim();
    const cleanPhone = String(telefono || '').trim();
    const cleanCedula = String(cedula || '').trim().toUpperCase();
    if (!cleanBank || !cleanPhone || !cleanCedula) {
      const err = new Error('banco, telefono y cedula son obligatorios');
      err.status = 422;
      throw err;
    }

    return withTransaction(async (client) => {
      const upd = await client.query(
        `UPDATE driver_profiles
         SET pago_movil_bank = $1,
             pago_movil_phone = $2,
             pago_movil_cedula = $3,
             usdt_email = $4,
             binance_id = $5,
             updated_at = NOW()
         WHERE user_id = $6
         RETURNING id, user_id, license_number, approval_status, is_online, rating_avg, rating_count,
                   pago_movil_bank, pago_movil_phone, pago_movil_cedula, usdt_email, binance_id`,
        [
          cleanBank.slice(0, 100),
          cleanPhone.slice(0, 40),
          cleanCedula.slice(0, 30),
          usdt_email ? String(usdt_email).trim().slice(0, 180) : null,
          binance_id ? String(binance_id).trim().slice(0, 60) : null,
          userId,
        ]
      );
      if (upd.rows.length === 0) {
        const err = new Error('Perfil de conductor no encontrado');
        err.status = 404;
        throw err;
      }
      const dp = upd.rows[0];
      return {
        wallet: {
          banco: dp.pago_movil_bank,
          telefono: dp.pago_movil_phone,
          cedula: dp.pago_movil_cedula,
          usdt_email: dp.usdt_email || '',
          binance_id: dp.binance_id || '',
        },
        driver_profile: dp,
      };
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
        const err = new Error('No puedes modificar los datos del vehículo mientras tienes una carrerita activa.');
        err.status = 409;
        throw err;
      }

      const existingRes = await client.query(
        `SELECT * FROM vehicles WHERE driver_profile_id = $1 ORDER BY created_at DESC LIMIT 1`,
        [driverProfileId]
      );
      const existing = existingRes.rows[0] || null;
      const previousCategory = existing?.category || null;

      let changedFields = [];
      if (!existing) {
        changedFields = ['Registro inicial de vehículo'];
      } else {
        if (existing.category !== category) changedFields.push('Categoría');
        if (String(existing.plate || '').trim().toUpperCase() !== normalizedPlate) changedFields.push('Placa');
        if (String(existing.brand || '').trim().toLowerCase() !== cleanBrand.toLowerCase()) changedFields.push('Marca');
        if (String(existing.model || '').trim().toLowerCase() !== cleanModel.toLowerCase()) changedFields.push('Modelo');
        if (Number(existing.year) !== Number(year)) changedFields.push('Año');
        if (String(existing.color || '').trim().toLowerCase() !== cleanColor.toLowerCase()) changedFields.push('Color');
        if (Number(existing.seats) !== Number(seats)) changedFields.push('Puestos');
      }
      const requiresApproval = !existing || changedFields.length > 0;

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
        changed_fields: changedFields,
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
        changed_fields: result.changed_fields,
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
    const activeBool = Boolean(isActive);
    const updated = await withTransaction(async (client) => {
      const res = activeBool
        ? await client.query(
            `UPDATE users SET is_active = TRUE, updated_at = NOW() WHERE id = $1
             RETURNING id, email, full_name, role, is_active, updated_at`,
            [targetUserId]
          )
        : await client.query(
            `UPDATE users
             SET is_active = FALSE,
                 active_session_id = NULL,
                 active_session_started_at = NULL,
                 active_session_expires_at = NULL,
                 active_session_ip = NULL,
                 active_session_user_agent = NULL,
                 updated_at = NOW()
             WHERE id = $1
             RETURNING id, email, full_name, role, is_active, updated_at`,
            [targetUserId]
          );
      if (res.rows.length === 0) {
        const err = new Error('Usuario no encontrado');
        err.status = 404;
        throw err;
      }
      return res.rows[0];
    });
    if (!activeBool) {
      await redisStore.invalidateCachedSession(updated.id);
    }
    if (!activeBool && authRealtimeEmitter?.emitSessionEvent) {
      authRealtimeEmitter.emitSessionEvent({
        type: 'session_revoked',
        user_id: updated.id,
        email: updated.email,
        role: updated.role,
      });
    }
    return updated;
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
