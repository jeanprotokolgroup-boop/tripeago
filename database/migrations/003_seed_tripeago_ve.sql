-- =============================================================================
-- TripeaGo — Migración 003: Seed Inicial "TripeaGo Venezuela"
-- Contraseña de prueba para todas las cuentas seed: TripeaGo2026!
-- =============================================================================

BEGIN;

-- 1. Contexto de tenant principal: TripeaGo Venezuela
SELECT set_config('app.tenant_id', '11111111-1111-4111-8111-111111111111', true);

INSERT INTO tenants (id, slug, name, country_code, currency_local, is_active)
VALUES (
    '11111111-1111-4111-8111-111111111111',
    'tripeago-ve',
    'TripeaGo Venezuela',
    'VE',
    'VES',
    TRUE
)
ON CONFLICT (id) DO NOTHING;

-- Usuarios seed (contraseña: TripeaGo2026!)
-- Admin
INSERT INTO users (id, tenant_id, email, password_hash, full_name, phone, role, is_active)
VALUES (
    'aaaa1111-1111-4111-8111-111111111111',
    '11111111-1111-4111-8111-111111111111',
    'admin@tripeago.ve',
    crypt('TripeaGo2026!', gen_salt('bf', 10)),
    'Anaicelys Brito (Central Admin)',
    '+58 412-5550101',
    'admin',
    TRUE
)
ON CONFLICT (tenant_id, email) DO NOTHING;

-- Pasajero
INSERT INTO users (id, tenant_id, email, password_hash, full_name, phone, role, is_active)
VALUES (
    'bbbb1111-1111-4111-8111-111111111111',
    '11111111-1111-4111-8111-111111111111',
    'pasajero@tripeago.ve',
    crypt('TripeaGo2026!', gen_salt('bf', 10)),
    'María Alejandra Rojas',
    '+58 414-5550202',
    'passenger',
    TRUE
)
ON CONFLICT (tenant_id, email) DO NOTHING;

-- Conductor aprobado (Carlos Mendoza — Corolla AB482CD)
INSERT INTO users (id, tenant_id, email, password_hash, full_name, phone, role, is_active)
VALUES (
    'cccc1111-1111-4111-8111-111111111111',
    '11111111-1111-4111-8111-111111111111',
    'conductor@tripeago.ve',
    crypt('TripeaGo2026!', gen_salt('bf', 10)),
    'Carlos Mendoza',
    '+58 424-5550303',
    'driver',
    TRUE
)
ON CONFLICT (tenant_id, email) DO NOTHING;

-- Conductor pendiente de aprobación (para probar CU-15)
INSERT INTO users (id, tenant_id, email, password_hash, full_name, phone, role, is_active)
VALUES (
    'cccc2222-2222-4222-8222-222222222222',
    '11111111-1111-4111-8111-111111111111',
    'pendiente@tripeago.ve',
    crypt('TripeaGo2026!', gen_salt('bf', 10)),
    'José Gregorio Pérez',
    '+58 416-5550404',
    'driver',
    TRUE
)
ON CONFLICT (tenant_id, email) DO NOTHING;

-- Perfiles de conductores
INSERT INTO driver_profiles (id, tenant_id, user_id, license_number, approval_status, is_online, rating_avg, rating_count, approved_by, approved_at)
VALUES (
    'dddd1111-1111-4111-8111-111111111111',
    '11111111-1111-4111-8111-111111111111',
    'cccc1111-1111-4111-8111-111111111111',
    'VE-LIC-20489122',
    'approved',
    TRUE,
    4.95,
    1,
    'aaaa1111-1111-4111-8111-111111111111',
    NOW() - INTERVAL '7 days'
)
ON CONFLICT (user_id) DO NOTHING;

INSERT INTO driver_profiles (id, tenant_id, user_id, license_number, approval_status, is_online, rating_avg, rating_count)
VALUES (
    'dddd2222-2222-4222-8222-222222222222',
    '11111111-1111-4111-8111-111111111111',
    'cccc2222-2222-4222-8222-222222222222',
    'VE-LIC-25901344',
    'pending',
    FALSE,
    5.00,
    0
)
ON CONFLICT (user_id) DO NOTHING;

-- Vehículo del conductor aprobado
INSERT INTO vehicles (id, tenant_id, driver_profile_id, plate, brand, model, year, color, category, seats, is_active)
VALUES (
    'eeee1111-1111-4111-8111-111111111111',
    '11111111-1111-4111-8111-111111111111',
    'dddd1111-1111-4111-8111-111111111111',
    'AB482CD',
    'Toyota',
    'Corolla',
    2022,
    'Blanco Perla',
    'standard',
    4,
    TRUE
)
ON CONFLICT (plate) DO NOTHING;

-- Viaje completado de muestra (Plaza Altamira -> C.C. Sambil Chacao, Caracas)
INSERT INTO trips (
    id, tenant_id, passenger_id, driver_id, vehicle_id, status, vehicle_category,
    origin_address, origin_lat, origin_lng,
    destination_address, destination_lat, destination_lng,
    estimated_distance_km, estimated_duration_min, estimated_fare_usd, estimated_fare_ves, exchange_rate_bcv,
    actual_distance_km, final_fare_usd, final_fare_ves,
    requested_at, accepted_at, started_at, completed_at
)
VALUES (
    'ffff1111-1111-4111-8111-111111111111',
    '11111111-1111-4111-8111-111111111111',
    'bbbb1111-1111-4111-8111-111111111111',
    'cccc1111-1111-4111-8111-111111111111',
    'eeee1111-1111-4111-8111-111111111111',
    'completed',
    'standard',
    'Plaza Francia de Altamira, Caracas', 10.4961, -66.8489,
    'C.C. Sambil Chacao, Caracas', 10.4894, -66.8548,
    4.800, 12, 4.50, 211.50, 47.0000,
    4.920, 4.65, 218.55,
    NOW() - INTERVAL '2 hours',
    NOW() - INTERVAL '1 hour 58 minutes',
    NOW() - INTERVAL '1 hour 53 minutes',
    NOW() - INTERVAL '1 hour 40 minutes'
)
ON CONFLICT (id) DO NOTHING;

-- Calificación del viaje completado
INSERT INTO ratings (id, tenant_id, trip_id, passenger_id, driver_id, score, comment)
VALUES (
    '99991111-1111-4111-8111-111111111111',
    '11111111-1111-4111-8111-111111111111',
    'ffff1111-1111-4111-8111-111111111111',
    'bbbb1111-1111-4111-8111-111111111111',
    'cccc1111-1111-4111-8111-111111111111',
    5,
    'Excelente pana, aire full frío y llegó rapidito.'
)
ON CONFLICT (trip_id) DO NOTHING;

-- Puntos GPS de muestra del viaje completado
INSERT INTO telemetry_points (tenant_id, trip_id, driver_id, lat, lng, speed_kmh, heading, recorded_at)
SELECT
    '11111111-1111-4111-8111-111111111111',
    'ffff1111-1111-4111-8111-111111111111',
    'cccc1111-1111-4111-8111-111111111111',
    pts.lat, pts.lng, pts.spd, pts.hdg, NOW() - pts.ago
FROM (VALUES
    (10.4961, -66.8489, 28.5, 215.0, INTERVAL '1 hour 52 minutes'),
    (10.4938, -66.8511, 36.2, 220.0, INTERVAL '1 hour 48 minutes'),
    (10.4915, -66.8530, 41.0, 210.0, INTERVAL '1 hour 44 minutes'),
    (10.4894, -66.8548, 12.0, 195.0, INTERVAL '1 hour 40 minutes')
) AS pts(lat, lng, spd, hdg, ago)
WHERE NOT EXISTS (
    SELECT 1 FROM telemetry_points WHERE trip_id = 'ffff1111-1111-4111-8111-111111111111'
);

-- 2. Segundo Tenant de prueba (para verificar aislamiento RLS)
SELECT set_config('app.tenant_id', '22222222-2222-4222-8222-222222222222', true);

INSERT INTO tenants (id, slug, name, country_code, currency_local, is_active)
VALUES (
    '22222222-2222-4222-8222-222222222222',
    'guayana-express',
    'Guayana Express Tenant Demo',
    'VE',
    'VES',
    TRUE
)
ON CONFLICT (id) DO NOTHING;

INSERT INTO users (id, tenant_id, email, password_hash, full_name, phone, role, is_active)
VALUES (
    'aaaa2222-2222-4222-8222-222222222222',
    '22222222-2222-4222-8222-222222222222',
    'admin@guayanaexpress.ve',
    crypt('TripeaGo2026!', gen_salt('bf', 10)),
    'Admin Guayana Express',
    '+58 412-5559999',
    'admin',
    TRUE
)
ON CONFLICT (tenant_id, email) DO NOTHING;

COMMIT;
