import { Router } from 'express';
import { authService } from './authService.js';
import { verifyJwt, requireRole } from '../../middleware/auth.js';

const router = Router();

// CU-01: Registro y Login
router.post('/auth/register', async (req, res, next) => {
  try {
    const data = await authService.register(req.body || {});
    res.status(201).json(data);
  } catch (err) {
    next(err);
  }
});

router.post('/auth/login', async (req, res, next) => {
  try {
    const data = await authService.login(req.body || {});
    res.json(data);
  } catch (err) {
    next(err);
  }
});

// Emisión de token de socket efímero (5 min) para WSS directo desde el navegador
router.post('/auth/socket-token', verifyJwt, (req, res) => {
  const data = authService.issueSocketToken(req.user);
  res.json(data);
});

// CU-02: Perfil del usuario autenticado
router.get('/auth/me', verifyJwt, async (req, res, next) => {
  try {
    const data = await authService.getProfile(req.user.tenantId, req.user.id);
    res.json(data);
  } catch (err) {
    next(err);
  }
});

router.patch('/auth/me', verifyJwt, async (req, res, next) => {
  try {
    const user = await authService.updateProfile(req.user.tenantId, req.user.id, req.body || {});
    res.json({ user });
  } catch (err) {
    next(err);
  }
});

// CU-09: Vehículo del conductor
router.get('/driver/vehicle', verifyJwt, requireRole('driver'), async (req, res, next) => {
  try {
    const profile = await authService.getProfile(req.user.tenantId, req.user.id);
    res.json({ vehicle: profile.vehicle, driver_profile: profile.driver_profile });
  } catch (err) {
    next(err);
  }
});

router.put('/driver/vehicle', verifyJwt, requireRole('driver'), async (req, res, next) => {
  try {
    const vehicle = await authService.upsertDriverVehicle(req.user.tenantId, req.user.id, req.body || {});
    res.json({ vehicle });
  } catch (err) {
    next(err);
  }
});

// CU-14: Administración de usuarios y creación de administradores
router.get('/admin/users', verifyJwt, requireRole('admin'), async (req, res, next) => {
  try {
    const users = await authService.listUsers(req.user.tenantId, { role: req.query.role });
    res.json({ users });
  } catch (err) {
    next(err);
  }
});

router.post('/admin/users', verifyJwt, requireRole('admin'), async (req, res, next) => {
  try {
    const user = await authService.createUserByAdmin(req.user.tenantId, req.body || {});
    res.status(201).json({ user });
  } catch (err) {
    next(err);
  }
});

router.patch('/admin/users/:id/status', verifyJwt, requireRole('admin'), async (req, res, next) => {
  try {
    const user = await authService.setUserStatus(req.user.tenantId, req.params.id, req.body?.is_active);
    res.json({ user });
  } catch (err) {
    next(err);
  }
});

// CU-15: Aprobación de conductores
router.get('/admin/drivers', verifyJwt, requireRole('admin'), async (req, res, next) => {
  try {
    const drivers = await authService.listDrivers(req.user.tenantId, { status: req.query.status });
    res.json({ drivers });
  } catch (err) {
    next(err);
  }
});

router.patch('/admin/drivers/:id/approval', verifyJwt, requireRole('admin'), async (req, res, next) => {
  try {
    const driverProfile = await authService.setDriverApproval(
      req.user.tenantId,
      req.user.id,
      req.params.id,
      req.body?.approval_status
    );
    res.json({ driver_profile: driverProfile });
  } catch (err) {
    next(err);
  }
});

export default router;
