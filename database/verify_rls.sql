-- =============================================================================
-- TripeaGo — Script de Verificación de Aislamiento RLS y Single Writer
-- Ejecutar conectado como tripeago_node o tripeago_python:
--   psql "$DATABASE_URL_NODE" -f database/verify_rls.sql
-- =============================================================================

\echo '=== 1. Sin app.tenant_id -> 0 filas visibles ==='
RESET app.tenant_id;
SELECT COUNT(*) AS users_without_tenant FROM users;

\echo '=== 2. Con Tenant TripeaGo Venezuela (1111...) -> solo usuarios de TripeaGo VE ==='
SET app.tenant_id = '11111111-1111-4111-8111-111111111111';
SELECT email, role, tenant_id FROM users ORDER BY email;

\echo '=== 3. Con Tenant Guayana Express (2222...) -> solo usuarios de Guayana Express ==='
SET app.tenant_id = '22222222-2222-4222-8222-222222222222';
SELECT email, role, tenant_id FROM users ORDER BY email;

\echo '=== 4. Intento de inserción cruzada bloqueado por WITH CHECK RLS ==='
DO $$
BEGIN
    INSERT INTO users (tenant_id, email, password_hash, full_name, role)
    VALUES (
        '11111111-1111-4111-8111-111111111111',
        'intruder@cross-tenant.ve',
        'x',
        'Intruder',
        'passenger'
    );
    RAISE EXCEPTION 'FALLO RLS: se permitió escritura cruzada de tenant';
EXCEPTION
    WHEN insufficient_privilege THEN
        RAISE NOTICE 'OK RLS: PostgreSQL bloqueó la escritura cruzada de tenant.';
END
$$;
