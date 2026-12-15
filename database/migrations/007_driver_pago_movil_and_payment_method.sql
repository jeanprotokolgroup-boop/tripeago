-- =============================================================================
-- TripeaGo — Migración 007: Datos de Pago Móvil del Conductor y Método de Pago del Viaje
-- Idempotente. Permite enviar el Pago Móvil al pasajero al aceptar y cambiar a efectivo.
-- =============================================================================

ALTER TABLE driver_profiles ADD COLUMN IF NOT EXISTS pago_movil_bank VARCHAR(100) DEFAULT 'Banco Banesco (0134)';
ALTER TABLE driver_profiles ADD COLUMN IF NOT EXISTS pago_movil_phone VARCHAR(40);
ALTER TABLE driver_profiles ADD COLUMN IF NOT EXISTS pago_movil_cedula VARCHAR(30);
ALTER TABLE driver_profiles ADD COLUMN IF NOT EXISTS usdt_email VARCHAR(180);
ALTER TABLE driver_profiles ADD COLUMN IF NOT EXISTS binance_id VARCHAR(60);

ALTER TABLE trips ADD COLUMN IF NOT EXISTS payment_method VARCHAR(20) NOT NULL DEFAULT 'pago_movil';
ALTER TABLE trips ADD COLUMN IF NOT EXISTS pago_movil_dismissed BOOLEAN NOT NULL DEFAULT FALSE;
