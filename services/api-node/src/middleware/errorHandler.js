export function notFoundHandler(req, res) {
  res.status(404).json({
    error: `Ruta no encontrada: ${req.method} ${req.originalUrl}`,
    code: 'NOT_FOUND',
  });
}

export function errorHandler(err, req, res, _next) {
  const status = err.status || (err.code === '23505' ? 409 : 500);
  const message =
    err.code === '23505'
      ? 'Conflicto: ya existe un registro con esos datos únicos'
      : err.message || 'Error interno del servidor';

  if (status >= 500) {
    console.error(`[API-Node Error] ${req.method} ${req.originalUrl}:`, err);
  }

  res.status(status).json({
    error: message,
    code: err.code || (status === 422 ? 'VALIDATION_ERROR' : 'API_ERROR'),
    ...(err.details ? { details: err.details } : {}),
    ...(err.alert ? { alert: err.alert } : {}),
  });
}
