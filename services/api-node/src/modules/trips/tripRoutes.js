import { Router } from 'express';
import { tripService } from './tripService.js';
import { verifyJwt, requireRole } from '../../middleware/auth.js';

const router = Router();

// CU-03: Solicitar viaje
router.post('/trips', verifyJwt, requireRole('passenger'), async (req, res, next) => {
  try {
    const data = await tripService.createTrip(req.user, req.rawJwt, req.body || {});
    res.status(201).json(data);
  } catch (err) {
    next(err);
  }
});

// Viaje activo del pasajero o conductor
router.get('/trips/active/current', verifyJwt, requireRole('passenger', 'driver'), async (req, res, next) => {
  try {
    const data = await tripService.getCurrentActiveTrip(req.user);
    res.json(data);
  } catch (err) {
    next(err);
  }
});

// CU-08: Historial de viajes
router.get('/trips/history', verifyJwt, async (req, res, next) => {
  try {
    const trips = await tripService.getTripHistory(req.user, {
      status: req.query.status,
      limit: req.query.limit,
    });
    res.json({ trips });
  } catch (err) {
    next(err);
  }
});

// CU-11: Solicitudes disponibles para conductor
router.get('/trips/available', verifyJwt, requireRole('driver'), async (req, res, next) => {
  try {
    const trips = await tripService.listAvailableTrips(req.user);
    res.json({ trips });
  } catch (err) {
    next(err);
  }
});

// CU-10: Disponibilidad del conductor
router.patch('/driver/availability', verifyJwt, requireRole('driver'), async (req, res, next) => {
  try {
    const driverProfile = await tripService.setDriverAvailability(req.user, Boolean(req.body?.is_online));
    res.json({ driver_profile: driverProfile });
  } catch (err) {
    next(err);
  }
});

// CU-16: Viajes activos para monitoreo Admin
router.get('/admin/trips/active', verifyJwt, requireRole('admin'), async (req, res, next) => {
  try {
    const trips = await tripService.listActiveTripsForAdmin();
    res.json({ trips });
  } catch (err) {
    next(err);
  }
});

// Detalle de viaje específico
router.get('/trips/:id', verifyJwt, async (req, res, next) => {
  try {
    const data = await tripService.getTripById(req.user, req.params.id);
    res.json(data);
  } catch (err) {
    next(err);
  }
});

// CU-11: Aceptar o rechazar solicitud
router.post('/trips/:id/accept', verifyJwt, requireRole('driver'), async (req, res, next) => {
  try {
    const trip = await tripService.acceptTrip(req.user, req.params.id);
    res.json({ trip });
  } catch (err) {
    next(err);
  }
});

router.post('/trips/:id/reject', verifyJwt, requireRole('driver'), async (req, res, next) => {
  try {
    const data = await tripService.rejectTrip(req.user, req.params.id);
    res.json(data);
  } catch (err) {
    next(err);
  }
});

// CU-12: Iniciar y completar viaje
router.post('/trips/:id/start', verifyJwt, requireRole('driver'), async (req, res, next) => {
  try {
    const trip = await tripService.startTrip(req.user, req.params.id);
    res.json({ trip });
  } catch (err) {
    next(err);
  }
});

router.post('/trips/:id/complete', verifyJwt, requireRole('driver'), async (req, res, next) => {
  try {
    const data = await tripService.completeTrip(req.user, req.params.id);
    res.json(data);
  } catch (err) {
    next(err);
  }
});

// Cambio de método de pago del viaje (Pago Móvil <-> Efectivo)
router.patch('/trips/:id/payment-method', verifyJwt, requireRole('passenger'), async (req, res, next) => {
  try {
    const data = await tripService.updateTripPaymentMethod(req.user, req.params.id, req.body || {});
    res.json(data);
  } catch (err) {
    next(err);
  }
});

// Cambio de ruta / destino en viaje activo (requested, accepted o in_progress)
router.patch('/trips/:id/route', verifyJwt, requireRole('passenger', 'admin'), async (req, res, next) => {
  try {
    const data = await tripService.updateTripRoute(req.user, req.rawJwt, req.params.id, req.body || {});
    res.json(data);
  } catch (err) {
    next(err);
  }
});

// CU-06: Cancelar viaje activo (requested, accepted o in_progress)
router.post('/trips/:id/cancel', verifyJwt, requireRole('passenger', 'admin'), async (req, res, next) => {
  try {
    const trip = await tripService.cancelTrip(req.user, req.params.id, req.body?.reason);
    res.json({ trip });
  } catch (err) {
    next(err);
  }
});

// CU-07: Calificar viaje (1–5)
router.post('/trips/:id/rating', verifyJwt, requireRole('passenger'), async (req, res, next) => {
  try {
    const rating = await tripService.rateTrip(req.user, req.params.id, req.body || {});
    res.status(201).json({ rating });
  } catch (err) {
    next(err);
  }
});

export default router;
