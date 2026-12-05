#!/usr/bin/env bash
# ==============================================================================
# TripeaGo — Ejecución Idempotente de Migraciones PostgreSQL 18 + RLS + Seed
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

echo "=== [2/3] Aplicando 002_rls_policies.sql (Single Writer + FORCE RLS) ==="
psql "${PG_OWNER_URL}" -v ON_ERROR_STOP=1 -f database/migrations/002_rls_policies.sql

echo "=== [3/4] Aplicando 003_seed_tripeago_ve.sql (TripeaGo Venezuela) ==="
psql "${PG_OWNER_URL}" -v ON_ERROR_STOP=1 -f database/migrations/003_seed_tripeago_ve.sql

echo "=== [4/5] Aplicando 004_demo_seed_pzo.sql (Dataset Demo Puerto Ordaz / Alta Vista) ==="
psql "${PG_OWNER_URL}" -v ON_ERROR_STOP=1 -f database/migrations/004_demo_seed_pzo.sql

echo "=== [5/5] Aplicando 005_user_avatar.sql (Avatar personalizado en users) ==="
psql "${PG_OWNER_URL}" -v ON_ERROR_STOP=1 -f database/migrations/005_user_avatar.sql

echo "=== Migraciones y Seed aplicados con éxito ==="
