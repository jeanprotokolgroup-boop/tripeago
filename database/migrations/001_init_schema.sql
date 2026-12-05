-- =============================================================================
-- TripeaGo — Migración 001: Esquema Relacional Multitenant (PostgreSQL 18)
-- Estados y roles en inglés en BD (traducidos en UI Blade)
-- =============================================================================

CREATE EXTENSION IF NOT EXISTS pgcrypto;

-- 1. Tenants (Empresas / Operadoras)
CREATE TABLE IF NOT EXISTS tenants (
    id              UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    slug            VARCHAR(80) NOT NULL UNIQUE,
    name            VARCHAR(150) NOT NULL,
    country_code    CHAR(2) NOT NULL DEFAULT 'VE',
    currency_local  VARCHAR(10) NOT NULL DEFAULT 'VES',
    is_active       BOOLEAN NOT NULL DEFAULT TRUE,
    created_at      TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at      TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- 2. Users (Pasajeros, Conductores, Administradores) — Único (tenant_id, email)
CREATE TABLE IF NOT EXISTS users (
    id              UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    tenant_id       UUID NOT NULL REFERENCES tenants(id) ON DELETE RESTRICT,
    email           VARCHAR(180) NOT NULL,
    password_hash   VARCHAR(255) NOT NULL,
    full_name       VARCHAR(150) NOT NULL,
    phone           VARCHAR(40),
    role            VARCHAR(20) NOT NULL CHECK (role IN ('passenger', 'driver', 'admin')),
    is_active       BOOLEAN NOT NULL DEFAULT TRUE,
    created_at      TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at      TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    CONSTRAINT uq_users_tenant_email UNIQUE (tenant_id, email)
);
CREATE INDEX IF NOT EXISTS idx_users_tenant_role ON users (tenant_id, role);

-- 3. Driver Profiles — user_id único
CREATE TABLE IF NOT EXISTS driver_profiles (
    id              UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    tenant_id       UUID NOT NULL REFERENCES tenants(id) ON DELETE RESTRICT,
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
CREATE INDEX IF NOT EXISTS idx_driver_profiles_tenant_status
    ON driver_profiles (tenant_id, approval_status, is_online);

-- 4. Vehicles — plate único global
CREATE TABLE IF NOT EXISTS vehicles (
    id                UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    tenant_id         UUID NOT NULL REFERENCES tenants(id) ON DELETE RESTRICT,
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
CREATE INDEX IF NOT EXISTS idx_vehicles_tenant_driver ON vehicles (tenant_id, driver_profile_id);

-- 5. Trips (Máquina de estados controlada únicamente por Node)
-- Transiciones válidas:
--   requested -> accepted | cancelled
--   accepted  -> in_progress | cancelled
--   in_progress -> completed  (SIN cancelación en MVP)
CREATE TABLE IF NOT EXISTS trips (
    id                     UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    tenant_id              UUID NOT NULL REFERENCES tenants(id) ON DELETE RESTRICT,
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
CREATE INDEX IF NOT EXISTS idx_trips_tenant_status ON trips (tenant_id, status, created_at DESC);
CREATE INDEX IF NOT EXISTS idx_trips_tenant_passenger ON trips (tenant_id, passenger_id, created_at DESC);
CREATE INDEX IF NOT EXISTS idx_trips_tenant_driver ON trips (tenant_id, driver_id, created_at DESC);

-- 6. Ratings — trip_id único, score 1..5
CREATE TABLE IF NOT EXISTS ratings (
    id           UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    tenant_id    UUID NOT NULL REFERENCES tenants(id) ON DELETE RESTRICT,
    trip_id      UUID NOT NULL UNIQUE REFERENCES trips(id) ON DELETE CASCADE,
    passenger_id UUID NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
    driver_id    UUID NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
    score        SMALLINT NOT NULL CHECK (score BETWEEN 1 AND 5),
    comment      VARCHAR(500),
    created_at   TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
CREATE INDEX IF NOT EXISTS idx_ratings_tenant_driver ON ratings (tenant_id, driver_id);

-- 7. Telemetry Points (Escritura exclusiva: Python FastAPI)
CREATE TABLE IF NOT EXISTS telemetry_points (
    id          BIGSERIAL PRIMARY KEY,
    tenant_id   UUID NOT NULL REFERENCES tenants(id) ON DELETE RESTRICT,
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
CREATE INDEX IF NOT EXISTS idx_telemetry_tenant_trip_time
    ON telemetry_points (tenant_id, trip_id, recorded_at ASC);

-- 8. Trip Events / Alertas de Telemetría (Escritura exclusiva: Python FastAPI)
CREATE TABLE IF NOT EXISTS trip_events (
    id          UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    tenant_id   UUID NOT NULL REFERENCES tenants(id) ON DELETE RESTRICT,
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
CREATE INDEX IF NOT EXISTS idx_trip_events_tenant_created
    ON trip_events (tenant_id, created_at DESC);
CREATE INDEX IF NOT EXISTS idx_trip_events_tenant_trip
    ON trip_events (tenant_id, trip_id);

-- Trigger utilitario para updated_at
CREATE OR REPLACE FUNCTION set_updated_at_timestamp()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = NOW();
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

DROP TRIGGER IF EXISTS trg_tenants_updated_at ON tenants;
CREATE TRIGGER trg_tenants_updated_at BEFORE UPDATE ON tenants FOR EACH ROW EXECUTE FUNCTION set_updated_at_timestamp();

DROP TRIGGER IF EXISTS trg_users_updated_at ON users;
CREATE TRIGGER trg_users_updated_at BEFORE UPDATE ON users FOR EACH ROW EXECUTE FUNCTION set_updated_at_timestamp();

DROP TRIGGER IF EXISTS trg_driver_profiles_updated_at ON driver_profiles;
CREATE TRIGGER trg_driver_profiles_updated_at BEFORE UPDATE ON driver_profiles FOR EACH ROW EXECUTE FUNCTION set_updated_at_timestamp();

DROP TRIGGER IF EXISTS trg_vehicles_updated_at ON vehicles;
CREATE TRIGGER trg_vehicles_updated_at BEFORE UPDATE ON vehicles FOR EACH ROW EXECUTE FUNCTION set_updated_at_timestamp();

DROP TRIGGER IF EXISTS trg_trips_updated_at ON trips;
CREATE TRIGGER trg_trips_updated_at BEFORE UPDATE ON trips FOR EACH ROW EXECUTE FUNCTION set_updated_at_timestamp();
