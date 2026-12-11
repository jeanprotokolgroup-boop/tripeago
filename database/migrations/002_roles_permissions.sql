-- =============================================================================
-- TripeaGo — Migración 002: Roles de Aplicación y Permisos Single Writer
-- =============================================================================

-- 1. Crear roles de aplicación sin privilegios de superusuario
DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'tripeago_node') THEN
        CREATE ROLE tripeago_node LOGIN PASSWORD 'tripeago_node_pass' NOSUPERUSER NOCREATEDB NOCREATEROLE;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'tripeago_python') THEN
        CREATE ROLE tripeago_python LOGIN PASSWORD 'tripeago_python_pass' NOSUPERUSER NOCREATEDB NOCREATEROLE;
    END IF;
EXCEPTION
    WHEN insufficient_privilege THEN
        RAISE NOTICE 'Sin privilegio CREATEROLE (BD gestionada): omitiendo creación de roles dedicados.';
END
$$;

-- 2. Permisos de esquema y matriz Single Writer sobre las 7 tablas
DO $$
BEGIN
    IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'tripeago_node')
       AND EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'tripeago_python') THEN
        GRANT USAGE ON SCHEMA public TO tripeago_node, tripeago_python;

        REVOKE ALL ON ALL TABLES IN SCHEMA public FROM tripeago_node, tripeago_python;
        REVOKE ALL ON ALL SEQUENCES IN SCHEMA public FROM tripeago_node, tripeago_python;

        -- Node.js y Auth API: escriben en tablas de negocio
        GRANT SELECT, INSERT, UPDATE, DELETE ON
            users, driver_profiles, vehicles, trips, ratings
        TO tripeago_node;

        -- Node.js: solo lectura en tablas de telemetría (dueño: Python)
        GRANT SELECT ON telemetry_points, trip_events TO tripeago_node;

        -- Python FastAPI: escribe en telemetry_points, trip_events
        GRANT SELECT, INSERT, UPDATE, DELETE ON telemetry_points, trip_events TO tripeago_python;
        GRANT USAGE, SELECT ON SEQUENCE telemetry_points_id_seq TO tripeago_python;

        -- Python FastAPI: solo lectura en tablas de negocio
        GRANT SELECT ON
            users, driver_profiles, vehicles, trips, ratings
        TO tripeago_python;
    END IF;
EXCEPTION
    WHEN insufficient_privilege OR undefined_object THEN
        RAISE NOTICE 'Omitiendo GRANTs de roles dedicados en entorno gestionado.';
END
$$;
