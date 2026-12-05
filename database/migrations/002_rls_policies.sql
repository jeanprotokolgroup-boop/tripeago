-- =============================================================================
-- TripeaGo — Migración 002: Roles Single Writer y FORCE ROW LEVEL SECURITY
-- =============================================================================

-- 1. Crear roles de aplicación (NO superusuarios, sin BYPASSRLS)
-- En PostgreSQL gestionado sin CREATEROLE (ej. Render Managed Postgres),
-- el propietario no superusuario ya queda sujeto a FORCE ROW LEVEL SECURITY.
DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'tripeago_node') THEN
        CREATE ROLE tripeago_node LOGIN PASSWORD 'tripeago_node_pass' NOSUPERUSER NOCREATEDB NOCREATEROLE NOBYPASSRLS;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'tripeago_python') THEN
        CREATE ROLE tripeago_python LOGIN PASSWORD 'tripeago_python_pass' NOSUPERUSER NOCREATEDB NOCREATEROLE NOBYPASSRLS;
    END IF;
EXCEPTION
    WHEN insufficient_privilege THEN
        RAISE NOTICE 'Sin privilegio CREATEROLE (BD gestionada): omitiendo creación de roles dedicados.';
END
$$;

-- Permisos de esquema y matriz Single Writer (cuando existen los roles dedicados)
DO $$
BEGIN
    IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'tripeago_node')
       AND EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'tripeago_python') THEN
        GRANT USAGE ON SCHEMA public TO tripeago_node, tripeago_python;

        REVOKE ALL ON ALL TABLES IN SCHEMA public FROM tripeago_node, tripeago_python;
        REVOKE ALL ON ALL SEQUENCES IN SCHEMA public FROM tripeago_node, tripeago_python;

        -- Node.js: escribe en tenants, users, driver_profiles, vehicles, trips, ratings
        GRANT SELECT, INSERT, UPDATE, DELETE ON
            tenants, users, driver_profiles, vehicles, trips, ratings
        TO tripeago_node;

        -- Node.js: solo lectura en tablas de telemetría (dueño: Python)
        GRANT SELECT ON telemetry_points, trip_events TO tripeago_node;

        -- Python FastAPI: escribe en telemetry_points, trip_events
        GRANT SELECT, INSERT, UPDATE, DELETE ON telemetry_points, trip_events TO tripeago_python;
        GRANT USAGE, SELECT ON SEQUENCE telemetry_points_id_seq TO tripeago_python;

        -- Python FastAPI: solo lectura en tablas de negocio (dueño: Node)
        GRANT SELECT ON
            tenants, users, driver_profiles, vehicles, trips, ratings
        TO tripeago_python;
    END IF;
EXCEPTION
    WHEN insufficient_privilege OR undefined_object THEN
        RAISE NOTICE 'Omitiendo GRANTs de roles dedicados en entorno gestionado.';
END
$$;

-- 3. Función auxiliar SECURITY DEFINER para resolver slug -> tenant_id antes de autenticar
-- Usa app.resolving_tenant_slug (transaccional) para funcionar también en PostgreSQL
-- gestionado donde el dueño no es superusuario y está sujeto a FORCE ROW LEVEL SECURITY.
CREATE OR REPLACE FUNCTION resolve_tenant_by_slug(p_slug TEXT)
RETURNS TABLE (id UUID, slug VARCHAR, name VARCHAR, is_active BOOLEAN)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public
AS $$
BEGIN
    PERFORM set_config('app.resolving_tenant_slug', COALESCE(p_slug, ''), true);
    RETURN QUERY
        SELECT t.id, t.slug, t.name, t.is_active
        FROM tenants t
        WHERE t.slug = p_slug AND t.is_active = TRUE
        LIMIT 1;
    PERFORM set_config('app.resolving_tenant_slug', '', true);
END;
$$;

DO $$
BEGIN
    IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'tripeago_node')
       AND EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'tripeago_python') THEN
        GRANT EXECUTE ON FUNCTION resolve_tenant_by_slug(TEXT) TO tripeago_node, tripeago_python;
    END IF;
EXCEPTION
    WHEN insufficient_privilege OR undefined_object THEN
        NULL;
END
$$;

-- 4. Habilitar y FORZAR Row Level Security (FORCE ROW LEVEL SECURITY)
ALTER TABLE tenants ENABLE ROW LEVEL SECURITY;
ALTER TABLE tenants FORCE ROW LEVEL SECURITY;

ALTER TABLE users ENABLE ROW LEVEL SECURITY;
ALTER TABLE users FORCE ROW LEVEL SECURITY;

ALTER TABLE driver_profiles ENABLE ROW LEVEL SECURITY;
ALTER TABLE driver_profiles FORCE ROW LEVEL SECURITY;

ALTER TABLE vehicles ENABLE ROW LEVEL SECURITY;
ALTER TABLE vehicles FORCE ROW LEVEL SECURITY;

ALTER TABLE trips ENABLE ROW LEVEL SECURITY;
ALTER TABLE trips FORCE ROW LEVEL SECURITY;

ALTER TABLE ratings ENABLE ROW LEVEL SECURITY;
ALTER TABLE ratings FORCE ROW LEVEL SECURITY;

ALTER TABLE telemetry_points ENABLE ROW LEVEL SECURITY;
ALTER TABLE telemetry_points FORCE ROW LEVEL SECURITY;

ALTER TABLE trip_events ENABLE ROW LEVEL SECURITY;
ALTER TABLE trip_events FORCE ROW LEVEL SECURITY;

-- 5. Políticas de aislamiento por current_setting('app.tenant_id', true)::uuid
DROP POLICY IF EXISTS rls_tenants_isolation ON tenants;
DROP POLICY IF EXISTS rls_tenants_select ON tenants;
DROP POLICY IF EXISTS rls_tenants_write ON tenants;
CREATE POLICY rls_tenants_select ON tenants
    FOR SELECT
    USING (
        id = NULLIF(current_setting('app.tenant_id', true), '')::uuid
        OR (
            NULLIF(current_setting('app.tenant_id', true), '') IS NULL
            AND slug = NULLIF(current_setting('app.resolving_tenant_slug', true), '')
            AND is_active = TRUE
        )
    );
CREATE POLICY rls_tenants_write ON tenants
    FOR ALL
    USING (id = NULLIF(current_setting('app.tenant_id', true), '')::uuid)
    WITH CHECK (id = NULLIF(current_setting('app.tenant_id', true), '')::uuid);

DROP POLICY IF EXISTS rls_users_isolation ON users;
CREATE POLICY rls_users_isolation ON users
    USING (tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::uuid)
    WITH CHECK (tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::uuid);

DROP POLICY IF EXISTS rls_driver_profiles_isolation ON driver_profiles;
CREATE POLICY rls_driver_profiles_isolation ON driver_profiles
    USING (tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::uuid)
    WITH CHECK (tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::uuid);

DROP POLICY IF EXISTS rls_vehicles_isolation ON vehicles;
CREATE POLICY rls_vehicles_isolation ON vehicles
    USING (tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::uuid)
    WITH CHECK (tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::uuid);

DROP POLICY IF EXISTS rls_trips_isolation ON trips;
CREATE POLICY rls_trips_isolation ON trips
    USING (tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::uuid)
    WITH CHECK (tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::uuid);

DROP POLICY IF EXISTS rls_ratings_isolation ON ratings;
CREATE POLICY rls_ratings_isolation ON ratings
    USING (tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::uuid)
    WITH CHECK (tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::uuid);

DROP POLICY IF EXISTS rls_telemetry_points_isolation ON telemetry_points;
CREATE POLICY rls_telemetry_points_isolation ON telemetry_points
    USING (tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::uuid)
    WITH CHECK (tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::uuid);

DROP POLICY IF EXISTS rls_trip_events_isolation ON trip_events;
CREATE POLICY rls_trip_events_isolation ON trip_events
    USING (tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::uuid)
    WITH CHECK (tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::uuid);
