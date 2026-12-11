-- =============================================================================
-- TripeaGo — Migración 001: Esquema Relacional Unificado (PostgreSQL 18)
-- Estados y roles en inglés en BD (traducidos en UI Blade)
-- =============================================================================

CREATE EXTENSION IF NOT EXISTS pgcrypto;

-- 1. Users (Pasajeros, Conductores, Administradores) — Correo único global
CREATE TABLE IF NOT EXISTS users (
    id              UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    email           VARCHAR(180) NOT NULL UNIQUE,
    password_hash   VARCHAR(255) NOT NULL,
    full_name       VARCHAR(150) NOT NULL,
    phone           VARCHAR(40),
    role            VARCHAR(20) NOT NULL CHECK (role IN ('passenger', 'driver', 'admin')),
    is_active       BOOLEAN NOT NULL DEFAULT TRUE,
    created_at      TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at      TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
CREATE INDEX IF NOT EXISTS idx_users_role ON users (role);

-- 2. Driver Profiles — user_id único
CREATE TABLE IF NOT EXISTS driver_profiles (
    id              UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id         UUID NOT NULL UNIQUE REFERENCES users(id) ON DELETE CASCADE,
    license_number  VARCHAR(60) NOT NULL,
    approval_status VARCHAR(20) NOT NULL DEFAULT 'pending'
                    CHECK (approval_status IN ('pending', 'approved', 'rejected')),
    is_online       BOOLEAN NOT NULL DEFAULT FALSE,
    rating_avg      NUMERIC(3, 2) NOT NULL DEFAULT 5.00,
    rating_count    INTEGER NOT NULL DEFAULT 0,
    approved_by     UUID REFERENCES users(id) ON DELETE SET NULL,
    approved_at     TIMESTAMPTZ,
    created_at      TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at      TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
CREATE INDEX IF NOT EXISTS idx_driver_profiles_status
    ON driver_profiles (approval_status, is_online);

-- 3. Vehicles — plate único global
CREATE TABLE IF NOT EXISTS vehicles (
    id                UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    driver_profile_id UUID NOT NULL REFERENCES driver_profiles(id) ON DELETE CASCADE,
    plate             VARCHAR(20) NOT NULL UNIQUE,
    brand             VARCHAR(60) NOT NULL,
    model             VARCHAR(60) NOT NULL,
    year              SMALLINT NOT NULL CHECK (year BETWEEN 1980 AND 2035),
    color             VARCHAR(40) NOT NULL,
    category          VARCHAR(20) NOT NULL DEFAULT 'standard'
                      CHECK (category IN ('standard', 'comfort', 'xl', 'moto')),
    seats             SMALLINT NOT NULL DEFAULT 4 CHECK (seats BETWEEN 1 AND 12),
    is_active         BOOLEAN NOT NULL DEFAULT TRUE,
    created_at        TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at        TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
CREATE INDEX IF NOT EXISTS idx_vehicles_driver ON vehicles (driver_profile_id);

-- 4. Trips (Máquina de estados controlada únicamente por Node)
-- Transiciones válidas:
--   requested -> accepted | cancelled
--   accepted  -> in_progress | cancelled
--   in_progress -> completed  (SIN cancelación en MVP)
CREATE TABLE IF NOT EXISTS trips (
    id                     UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    passenger_id           UUID NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
    driver_id              UUID REFERENCES users(id) ON DELETE SET NULL,
    vehicle_id             UUID REFERENCES vehicles(id) ON DELETE SET NULL,
    status                 VARCHAR(20) NOT NULL DEFAULT 'requested'
                           CHECK (status IN ('requested', 'accepted', 'in_progress', 'completed', 'cancelled')),
    vehicle_category       VARCHAR(20) NOT NULL DEFAULT 'standard'
                           CHECK (vehicle_category IN ('standard', 'comfort', 'xl', 'moto')),
    origin_address         VARCHAR(255) NOT NULL,
    origin_lat             DOUBLE PRECISION NOT NULL CHECK (origin_lat BETWEEN 0.6 AND 12.2),
    origin_lng             DOUBLE PRECISION NOT NULL CHECK (origin_lng BETWEEN -73.4 AND -59.8),
    destination_address    VARCHAR(255) NOT NULL,
    destination_lat        DOUBLE PRECISION NOT NULL CHECK (destination_lat BETWEEN 0.6 AND 12.2),
    destination_lng        DOUBLE PRECISION NOT NULL CHECK (destination_lng BETWEEN -73.4 AND -59.8),
    estimated_distance_km  NUMERIC(10, 3) NOT NULL DEFAULT 0,
    estimated_duration_min INTEGER NOT NULL DEFAULT 0,
    estimated_fare_usd     NUMERIC(10, 2) NOT NULL DEFAULT 0,
    estimated_fare_ves     NUMERIC(14, 2) NOT NULL DEFAULT 0,
    exchange_rate_bcv      NUMERIC(12, 4) NOT NULL DEFAULT 47.0000,
    actual_distance_km     NUMERIC(10, 3),
    final_fare_usd         NUMERIC(10, 2),
    final_fare_ves         NUMERIC(14, 2),
    cancel_reason          VARCHAR(255),
    cancelled_by           UUID REFERENCES users(id) ON DELETE SET NULL,
    requested_at           TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    accepted_at            TIMESTAMPTZ,
    started_at             TIMESTAMPTZ,
    completed_at           TIMESTAMPTZ,
    cancelled_at           TIMESTAMPTZ,
    created_at             TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at             TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
CREATE INDEX IF NOT EXISTS idx_trips_status ON trips (status, created_at DESC);
CREATE INDEX IF NOT EXISTS idx_trips_passenger ON trips (passenger_id, created_at DESC);
CREATE INDEX IF NOT EXISTS idx_trips_driver ON trips (driver_id, created_at DESC);

-- 5. Ratings — trip_id único, score 1..5
CREATE TABLE IF NOT EXISTS ratings (
    id           UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    trip_id      UUID NOT NULL UNIQUE REFERENCES trips(id) ON DELETE CASCADE,
    passenger_id UUID NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
    driver_id    UUID NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
    score        SMALLINT NOT NULL CHECK (score BETWEEN 1 AND 5),
    comment      VARCHAR(500),
    created_at   TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
CREATE INDEX IF NOT EXISTS idx_ratings_driver ON ratings (driver_id);

-- 6. Telemetry Points (Escritura exclusiva: Python FastAPI)
CREATE TABLE IF NOT EXISTS telemetry_points (
    id          BIGSERIAL PRIMARY KEY,
    trip_id     UUID NOT NULL REFERENCES trips(id) ON DELETE CASCADE,
    driver_id   UUID NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
    lat         DOUBLE PRECISION NOT NULL CHECK (lat BETWEEN 0.6 AND 12.2),
    lng         DOUBLE PRECISION NOT NULL CHECK (lng BETWEEN -73.4 AND -59.8),
    speed_kmh   NUMERIC(6, 2) NOT NULL DEFAULT 0 CHECK (speed_kmh >= 0),
    heading     NUMERIC(6, 2) NOT NULL DEFAULT 0 CHECK (heading BETWEEN 0 AND 360),
    accuracy_m  NUMERIC(7, 2) DEFAULT 10.0,
    recorded_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    created_at  TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
CREATE INDEX IF NOT EXISTS idx_telemetry_trip_time
    ON telemetry_points (trip_id, recorded_at ASC);

-- 7. Trip Events / Alertas de Telemetría (Escritura exclusiva: Python FastAPI)
CREATE TABLE IF NOT EXISTS trip_events (
    id          UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    trip_id     UUID NOT NULL REFERENCES trips(id) ON DELETE CASCADE,
    driver_id   UUID REFERENCES users(id) ON DELETE SET NULL,
    event_type  VARCHAR(40) NOT NULL
                CHECK (event_type IN ('speeding', 'signal_loss', 'route_deviation', 'geofence_violation')),
    severity    VARCHAR(20) NOT NULL DEFAULT 'medium'
                CHECK (severity IN ('low', 'medium', 'high', 'critical')),
    message     VARCHAR(300) NOT NULL,
    lat         DOUBLE PRECISION,
    lng         DOUBLE PRECISION,
    metadata    JSONB NOT NULL DEFAULT '{}'::jsonb,
    resolved    BOOLEAN NOT NULL DEFAULT FALSE,
    created_at  TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
CREATE INDEX IF NOT EXISTS idx_trip_events_created
    ON trip_events (created_at DESC);
CREATE INDEX IF NOT EXISTS idx_trip_events_trip
    ON trip_events (trip_id);

-- 8. Migración idempotente automática para entornos existentes con esquema multitenant previo
DO $$
DECLARE
    tbl TEXT;
BEGIN
    FOREACH tbl IN ARRAY ARRAY[
        'tenants', 'users', 'driver_profiles', 'vehicles',
        'trips', 'ratings', 'telemetry_points', 'trip_events'
    ]
    LOOP
        IF to_regclass('public.' || tbl) IS NOT NULL THEN
            EXECUTE format('DROP POLICY IF EXISTS rls_%I_isolation ON %I', tbl, tbl);
            EXECUTE format('DROP POLICY IF EXISTS rls_%I_select ON %I', tbl, tbl);
            EXECUTE format('DROP POLICY IF EXISTS rls_%I_write ON %I', tbl, tbl);
            EXECUTE format('ALTER TABLE %I NO FORCE ROW LEVEL SECURITY', tbl);
            EXECUTE format('ALTER TABLE %I DISABLE ROW LEVEL SECURITY', tbl);
        END IF;
    END LOOP;
END
$$;

DROP FUNCTION IF EXISTS resolve_tenant_by_slug(TEXT);

DROP INDEX IF EXISTS idx_users_tenant_role;
DROP INDEX IF EXISTS idx_driver_profiles_tenant_status;
DROP INDEX IF EXISTS idx_vehicles_tenant_driver;
DROP INDEX IF EXISTS idx_trips_tenant_status;
DROP INDEX IF EXISTS idx_trips_tenant_passenger;
DROP INDEX IF EXISTS idx_trips_tenant_driver;
DROP INDEX IF EXISTS idx_ratings_tenant_driver;
DROP INDEX IF EXISTS idx_telemetry_tenant_trip_time;
DROP INDEX IF EXISTS idx_trip_events_tenant_created;
DROP INDEX IF EXISTS idx_trip_events_tenant_trip;

ALTER TABLE users DROP CONSTRAINT IF EXISTS uq_users_tenant_email;
DO $$
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM pg_constraint
        WHERE conrelid = 'users'::regclass
          AND contype = 'u'
          AND pg_get_constraintdef(oid) LIKE '%(email)%'
    ) THEN
        ALTER TABLE users ADD CONSTRAINT uq_users_email UNIQUE (email);
    END IF;
END
$$;

ALTER TABLE users DROP COLUMN IF EXISTS tenant_id;
ALTER TABLE driver_profiles DROP COLUMN IF EXISTS tenant_id;
ALTER TABLE vehicles DROP COLUMN IF EXISTS tenant_id;
ALTER TABLE trips DROP COLUMN IF EXISTS tenant_id;
ALTER TABLE ratings DROP COLUMN IF EXISTS tenant_id;
ALTER TABLE telemetry_points DROP COLUMN IF EXISTS tenant_id;
ALTER TABLE trip_events DROP COLUMN IF EXISTS tenant_id;

DROP TABLE IF EXISTS tenants CASCADE;

-- Trigger utilitario para updated_at
CREATE OR REPLACE FUNCTION set_updated_at_timestamp()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = NOW();
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

DROP TRIGGER IF EXISTS trg_users_updated_at ON users;
CREATE TRIGGER trg_users_updated_at BEFORE UPDATE ON users FOR EACH ROW EXECUTE FUNCTION set_updated_at_timestamp();

DROP TRIGGER IF EXISTS trg_driver_profiles_updated_at ON driver_profiles;
CREATE TRIGGER trg_driver_profiles_updated_at BEFORE UPDATE ON driver_profiles FOR EACH ROW EXECUTE FUNCTION set_updated_at_timestamp();

DROP TRIGGER IF EXISTS trg_vehicles_updated_at ON vehicles;
CREATE TRIGGER trg_vehicles_updated_at BEFORE UPDATE ON vehicles FOR EACH ROW EXECUTE FUNCTION set_updated_at_timestamp();

DROP TRIGGER IF EXISTS trg_trips_updated_at ON trips;
CREATE TRIGGER trg_trips_updated_at BEFORE UPDATE ON trips FOR EACH ROW EXECUTE FUNCTION set_updated_at_timestamp();
