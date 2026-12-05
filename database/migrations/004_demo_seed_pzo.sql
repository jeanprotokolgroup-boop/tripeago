-- =============================================================================
-- TripeaGo — Migración 004: Dataset Demo Completo (Alta Vista, Puerto Ordaz)
-- Idempotente. Contraseña común para todas las cuentas demo: TripeaGo2026!
-- =============================================================================

BEGIN;

SELECT set_config('app.tenant_id', '11111111-1111-4111-8111-111111111111', true);

-- Administrador adicional
INSERT INTO users (id, tenant_id, email, password_hash, full_name, phone, role, is_active)
VALUES (
    'aaaa3333-3333-4333-8333-333333333333',
    '11111111-1111-4111-8111-111111111111',
    'wladimir@tripeago.ve',
    crypt('TripeaGo2026!', gen_salt('bf', 10)),
    'Wladimir Figuera (Supervisor)',
    '+58 412-5550199',
    'admin',
    TRUE
)
ON CONFLICT (tenant_id, email) DO NOTHING;

-- Pasajeros demo adicionales
INSERT INTO users (id, tenant_id, email, password_hash, full_name, phone, role, is_active)
VALUES
    (
        'bbbb2222-2222-4222-8222-222222222222',
        '11111111-1111-4111-8111-111111111111',
        'sofia@tripeago.ve',
        crypt('TripeaGo2026!', gen_salt('bf', 10)),
        'Sofía Ramírez',
        '+58 414-3228810',
        'passenger',
        TRUE
    ),
    (
        'bbbb3333-3333-4333-8333-333333333333',
        '11111111-1111-4111-8111-111111111111',
        'diego@tripeago.ve',
        crypt('TripeaGo2026!', gen_salt('bf', 10)),
        'Diego Rivas',
        '+58 424-9104421',
        'passenger',
        TRUE
    )
ON CONFLICT (tenant_id, email) DO NOTHING;

-- Segundo conductor aprobado (Luis Herrera - Moto Bera SBR) + Segunda conductora pendiente (Elena Márquez)
INSERT INTO users (id, tenant_id, email, password_hash, full_name, phone, role, is_active)
VALUES
    (
        'cccc3333-3333-4333-8333-333333333333',
        '11111111-1111-4111-8111-111111111111',
        'luis.herrera@tripeago.ve',
        crypt('TripeaGo2026!', gen_salt('bf', 10)),
        'Luis Herrera',
        '+58 412-8812203',
        'driver',
        TRUE
    ),
    (
        'cccc4444-4444-4444-8444-444444444444',
        '11111111-1111-4111-8111-111111111111',
        'elena.marquez@tripeago.ve',
        crypt('TripeaGo2026!', gen_salt('bf', 10)),
        'Elena Márquez',
        '+58 416-7731920',
        'driver',
        TRUE
    )
ON CONFLICT (tenant_id, email) DO NOTHING;

INSERT INTO driver_profiles (id, tenant_id, user_id, license_number, approval_status, is_online, rating_avg, rating_count, approved_by, approved_at)
VALUES
    (
        'dddd3333-3333-4333-8333-333333333333',
        '11111111-1111-4111-8111-111111111111',
        'cccc3333-3333-4333-8333-333333333333',
        'VE-LIC-21004773',
        'approved',
        TRUE,
        4.85,
        1,
        'aaaa1111-1111-4111-8111-111111111111',
        NOW() - INTERVAL '4 days'
    ),
    (
        'dddd4444-4444-4444-8444-444444444444',
        '11111111-1111-4111-8111-111111111111',
        'cccc4444-4444-4444-8444-444444444444',
        'VE-LIC-19834120',
        'pending',
        FALSE,
        5.00,
        0,
        NULL,
        NULL
    )
ON CONFLICT (user_id) DO NOTHING;

INSERT INTO vehicles (id, tenant_id, driver_profile_id, plate, brand, model, year, color, category, seats, is_active)
VALUES
    (
        'eeee3333-3333-4333-8333-333333333333',
        '11111111-1111-4111-8111-111111111111',
        'dddd3333-3333-4333-8333-333333333333',
        'AA731K',
        'Bera',
        'SBR 150',
        2024,
        'Rojo',
        'moto',
        1,
        TRUE
    ),
    (
        'eeee4444-4444-4444-8444-444444444444',
        '11111111-1111-4111-8111-111111111111',
        'dddd4444-4444-4444-8444-444444444444',
        'AE812LM',
        'Hyundai',
        'Elantra',
        2021,
        'Gris Plata',
        'comfort',
        4,
        TRUE
    )
ON CONFLICT (plate) DO NOTHING;

-- Viajes demo completados en Alta Vista, Puerto Ordaz, Edo. Bolívar
INSERT INTO trips (
    id, tenant_id, passenger_id, driver_id, vehicle_id, status, vehicle_category,
    origin_address, origin_lat, origin_lng,
    destination_address, destination_lat, destination_lng,
    estimated_distance_km, estimated_duration_min, estimated_fare_usd, estimated_fare_ves, exchange_rate_bcv,
    actual_distance_km, final_fare_usd, final_fare_ves,
    requested_at, accepted_at, started_at, completed_at
)
VALUES
    (
        'ffff2222-2222-4222-8222-222222222222',
        '11111111-1111-4111-8111-111111111111',
        'bbbb1111-1111-4111-8111-111111111111',
        'cccc1111-1111-4111-8111-111111111111',
        'eeee1111-1111-4111-8111-111111111111',
        'completed',
        'standard',
        'C.C. Orinokia Mall, Alta Vista, Puerto Ordaz', 8.2974, -62.7421,
        'Aeropuerto Manuel Carlos Piar, Puerto Ordaz', 8.2885, -62.7604,
        3.600, 9, 4.35, 204.45, 47.0000,
        3.750, 4.44, 208.68,
        NOW() - INTERVAL '5 hours',
        NOW() - INTERVAL '4 hours 58 minutes',
        NOW() - INTERVAL '4 hours 53 minutes',
        NOW() - INTERVAL '4 hours 42 minutes'
    ),
    (
        'ffff3333-3333-4333-8333-333333333333',
        '11111111-1111-4111-8111-111111111111',
        'bbbb1111-1111-4111-8111-111111111111',
        'cccc3333-3333-4333-8333-333333333333',
        'eeee3333-3333-4333-8333-333333333333',
        'completed',
        'moto',
        'C.C. Alta Vista II, Puerto Ordaz', 8.2953, -62.7418,
        'Unare II, Paseo Caroní, Puerto Ordaz', 8.2795, -62.7712,
        4.900, 11, 3.90, 183.30, 47.0000,
        5.050, 3.96, 186.12,
        NOW() - INTERVAL '1 day',
        NOW() - INTERVAL '23 hours 57 minutes',
        NOW() - INTERVAL '23 hours 52 minutes',
        NOW() - INTERVAL '23 hours 40 minutes'
    ),
    (
        'ffff4444-4444-4444-8444-444444444444',
        '11111111-1111-4111-8111-111111111111',
        'bbbb2222-2222-4222-8222-222222222222',
        'cccc1111-1111-4111-8111-111111111111',
        'eeee1111-1111-4111-8111-111111111111',
        'completed',
        'comfort',
        'C.C. Orinokia Mall, Alta Vista, Puerto Ordaz', 8.2974, -62.7421,
        'San Félix, Ciudad Guayana, Edo. Bolívar', 8.3746, -62.6486,
        14.200, 22, 15.16, 712.52, 47.0000,
        14.500, 15.42, 724.74,
        NOW() - INTERVAL '2 days',
        NOW() - INTERVAL '47 hours 56 minutes',
        NOW() - INTERVAL '47 hours 50 minutes',
        NOW() - INTERVAL '47 hours 25 minutes'
    )
ON CONFLICT (id) DO NOTHING;

-- Calificaciones demo
INSERT INTO ratings (id, tenant_id, trip_id, passenger_id, driver_id, score, comment)
VALUES
    (
        '99992222-2222-4222-8222-222222222222',
        '11111111-1111-4111-8111-111111111111',
        'ffff2222-2222-4222-8222-222222222222',
        'bbbb1111-1111-4111-8111-111111111111',
        'cccc1111-1111-4111-8111-111111111111',
        5,
        'Llegamos rapidito al aeropuerto de Puerto Ordaz, full recomendado.'
    ),
    (
        '99993333-3333-4333-8333-333333333333',
        '11111111-1111-4111-8111-111111111111',
        'ffff3333-3333-4333-8333-333333333333',
        'bbbb1111-1111-4111-8111-111111111111',
        'cccc3333-3333-4333-8333-333333333333',
        5,
        'Moto al tiro por Paseo Caroní, sin cola.'
    )
ON CONFLICT (trip_id) DO NOTHING;

-- Puntos GPS reales en Puerto Ordaz (Av. Guayana: Orinokia Mall -> Aeropuerto)
INSERT INTO telemetry_points (tenant_id, trip_id, driver_id, lat, lng, speed_kmh, heading, recorded_at)
SELECT
    '11111111-1111-4111-8111-111111111111',
    'ffff2222-2222-4222-8222-222222222222',
    'cccc1111-1111-4111-8111-111111111111',
    pts.lat, pts.lng, pts.spd, pts.hdg, NOW() - pts.ago
FROM (VALUES
    (8.2974, -62.7421, 32.0, 240.0, INTERVAL '4 hours 52 minutes'),
    (8.2945, -62.7480, 54.0, 242.0, INTERVAL '4 hours 49 minutes'),
    (8.2915, -62.7545, 68.5, 245.0, INTERVAL '4 hours 46 minutes'),
    (8.2885, -62.7604, 18.0, 250.0, INTERVAL '4 hours 42 minutes')
) AS pts(lat, lng, spd, hdg, ago)
WHERE NOT EXISTS (
    SELECT 1 FROM telemetry_points WHERE trip_id = 'ffff2222-2222-4222-8222-222222222222'
);

-- Evento de telemetría demo en Alta Vista / Paseo Caroní (para poblar Central Admin Alertas)
INSERT INTO trip_events (id, tenant_id, trip_id, driver_id, event_type, severity, message, lat, lng, metadata)
VALUES (
    '88881111-1111-4111-8111-111111111111',
    '11111111-1111-4111-8111-111111111111',
    'ffff3333-3333-4333-8333-333333333333',
    'cccc3333-3333-4333-8333-333333333333',
    'speeding',
    'high',
    'Exceso de velocidad detectado en Paseo Caroní: 104.2 km/h (límite 95 km/h)',
    8.2870,
    -62.7560,
    '{"speed_kmh": 104.2, "limit_kmh": 95.0, "zone": "Paseo Caroní, Puerto Ordaz"}'::jsonb
)
ON CONFLICT (id) DO NOTHING;

COMMIT;
