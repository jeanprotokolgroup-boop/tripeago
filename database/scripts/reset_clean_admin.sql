BEGIN;

TRUNCATE TABLE
    trip_events,
    telemetry_points,
    ratings,
    trips,
    vehicles,
    driver_profiles,
    users
RESTART IDENTITY CASCADE;

INSERT INTO users (id, email, password_hash, full_name, phone, role, is_active)
VALUES (
    'aaaa0000-0000-4000-8000-000000000001',
    'admin',
    crypt('admin', gen_salt('bf', 10)),
    'Administrador TripeaGo',
    NULL,
    'admin',
    TRUE
);

COMMIT;
