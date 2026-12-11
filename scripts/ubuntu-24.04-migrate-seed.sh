#!/usr/bin/env bash
# ==============================================================================
# TripeaGo — Ejecución Idempotente de Migraciones PostgreSQL 18 + Seed
# Uso: bash scripts/ubuntu-24.04-migrate-seed.sh
# ==============================================================================
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "${ROOT_DIR}"

if [[ -f .env ]]; then
  set -a
  source .env
  set +a
fi

PG_OWNER_URL="postgresql://${POSTGRES_USER:-tripeago_owner}:${POSTGRES_PASSWORD:-tripeago_owner_pass}@${POSTGRES_HOST:-127.0.0.1}:${POSTGRES_PORT:-5432}/${POSTGRES_DB:-tripeago}"

echo "=== [1/3] Aplicando 001_init_schema.sql ==="
psql "${PG_OWNER_URL}" -v ON_ERROR_STOP=1 -f database/migrations/001_init_schema.sql

echo "=== [2/6] Aplicando 002_roles_permissions.sql (Roles Single Writer) ==="
psql "${PG_OWNER_URL}" -v ON_ERROR_STOP=1 -f database/migrations/002_roles_permissions.sql

echo "=== [3/6] Aplicando 003_seed_tripeago_ve.sql (TripeaGo Venezuela) ==="
psql "${PG_OWNER_URL}" -v ON_ERROR_STOP=1 -f database/migrations/003_seed_tripeago_ve.sql

echo "=== [4/6] Aplicando 004_demo_seed_pzo.sql (Dataset Demo Puerto Ordaz / Alta Vista) ==="
psql "${PG_OWNER_URL}" -v ON_ERROR_STOP=1 -f database/migrations/004_demo_seed_pzo.sql

echo "=== [5/6] Aplicando 005_user_avatar.sql (Avatar personalizado en users) ==="
psql "${PG_OWNER_URL}" -v ON_ERROR_STOP=1 -f database/migrations/005_user_avatar.sql

echo "=== [6/6] Aplicando 006_remove_multitenancy.sql (Limpieza esquema único) ==="
psql "${PG_OWNER_URL}" -v ON_ERROR_STOP=1 -f database/migrations/006_remove_multitenancy.sql

echo "=== Migraciones y Seed aplicados con éxito ==="
