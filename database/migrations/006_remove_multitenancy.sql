-- =============================================================================
-- TripeaGo — Migración 006: Simplificación a Modelo Relacional Único (Idempotente)
-- Elimina políticas RLS heredadas, función resolve_tenant_by_slug, columna tenant_id
-- y tabla tenants en entornos ya existentes.
-- =============================================================================

BEGIN;

-- 1. Eliminar políticas RLS y desactivar Row Level Security si existen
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

-- 2. Eliminar función de resolución por slug
DROP FUNCTION IF EXISTS resolve_tenant_by_slug(TEXT);

-- 3. Eliminar índices compuestos basados en tenant_id si existen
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

-- 4. Garantizar correo único global en users (eliminando el constraint compuesto previo)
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

-- 5. Eliminar columna tenant_id de todas las tablas de dominio y telemetría
ALTER TABLE users DROP COLUMN IF EXISTS tenant_id;
ALTER TABLE driver_profiles DROP COLUMN IF EXISTS tenant_id;
ALTER TABLE vehicles DROP COLUMN IF EXISTS tenant_id;
ALTER TABLE trips DROP COLUMN IF EXISTS tenant_id;
ALTER TABLE ratings DROP COLUMN IF EXISTS tenant_id;
ALTER TABLE telemetry_points DROP COLUMN IF EXISTS tenant_id;
ALTER TABLE trip_events DROP COLUMN IF EXISTS tenant_id;

-- 6. Eliminar trigger y tabla tenants
DROP TRIGGER IF EXISTS trg_tenants_updated_at ON tenants;
DROP TABLE IF EXISTS tenants CASCADE;

-- 7. Crear índices optimizados de instancia única
CREATE INDEX IF NOT EXISTS idx_users_role ON users (role);
CREATE INDEX IF NOT EXISTS idx_driver_profiles_status ON driver_profiles (approval_status, is_online);
CREATE INDEX IF NOT EXISTS idx_vehicles_driver ON vehicles (driver_profile_id);
CREATE INDEX IF NOT EXISTS idx_trips_status ON trips (status, created_at DESC);
CREATE INDEX IF NOT EXISTS idx_trips_passenger ON trips (passenger_id, created_at DESC);
CREATE INDEX IF NOT EXISTS idx_trips_driver ON trips (driver_id, created_at DESC);
CREATE INDEX IF NOT EXISTS idx_ratings_driver ON ratings (driver_id);
CREATE INDEX IF NOT EXISTS idx_telemetry_trip_time ON telemetry_points (trip_id, recorded_at ASC);
CREATE INDEX IF NOT EXISTS idx_trip_events_created ON trip_events (created_at DESC);
CREATE INDEX IF NOT EXISTS idx_trip_events_trip ON trip_events (trip_id);

COMMIT;
