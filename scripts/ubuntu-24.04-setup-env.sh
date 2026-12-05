#!/usr/bin/env bash
# ==============================================================================
# TripeaGo — Configuración de Entorno, PostgreSQL 18, Redis 8.12.0 y Dependencias
# Uso: bash scripts/ubuntu-24.04-setup-env.sh
# ==============================================================================
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "${ROOT_DIR}"

echo "=== [1/5] Preparando archivo .env raíz ==="
if [[ ! -f .env ]]; then
  cp .env.example .env
  # Ajustar hosts para despliegue nativo en Ubuntu (localhost)
  sed -i 's/POSTGRES_HOST=postgres/POSTGRES_HOST=127.0.0.1/g' .env
  sed -i 's/REDIS_HOST=redis/REDIS_HOST=127.0.0.1/g' .env
  sed -i 's/@postgres:5432/@127.0.0.1:5432/g' .env
  sed -i 's/@redis:6379/@127.0.0.1:6379/g' .env
  sed -i 's|http://api-node:3001|http://127.0.0.1:3001|g' .env
  sed -i 's|http://api-python:8001|http://127.0.0.1:8001|g' .env
  echo "[OK] .env creado desde .env.example (hosts configurados a 127.0.0.1)"
fi

set -a
source .env
set +a

echo "=== [2/5] Configurando base de datos y usuario propietario en PostgreSQL 18 ==="
sudo -u postgres psql -v ON_ERROR_STOP=1 <<SQL
DO \$\$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = '${POSTGRES_USER}') THEN
        CREATE ROLE ${POSTGRES_USER} LOGIN PASSWORD '${POSTGRES_PASSWORD}' CREATEDB CREATEROLE;
    END IF;
END
\$\$;
SELECT 'CREATE DATABASE ${POSTGRES_DB} OWNER ${POSTGRES_USER}'
WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = '${POSTGRES_DB}')\gexec
SQL

echo "=== [3/5] Configurando Redis 8.12.0 (solo memoria, TTL, contraseña y bind local) ==="
if [[ -f /etc/redis/redis.conf ]]; then
  sudo sed -i "s/^#\? *requirepass .*/requirepass ${REDIS_PASSWORD}/" /etc/redis/redis.conf
  sudo sed -i "s/^bind .*/bind 127.0.0.1 -::1/" /etc/redis/redis.conf
  grep -q "^maxmemory " /etc/redis/redis.conf || echo "maxmemory 256mb" | sudo tee -a /etc/redis/redis.conf >/dev/null
  grep -q "^maxmemory-policy " /etc/redis/redis.conf || echo "maxmemory-policy volatile-lru" | sudo tee -a /etc/redis/redis.conf >/dev/null
  sudo systemctl restart redis-server
fi

echo "=== [4/5] Instalando dependencias de Node (:3001) y Python (:8001) ==="
cp .env services/api-node/.env
(cd services/api-node && npm install)

cp .env services/api-python/.env
python3.14 -m venv services/api-python/.venv
services/api-python/.venv/bin/pip install --upgrade pip
services/api-python/.venv/bin/pip install -r services/api-python/requirements.txt

echo "=== [5/5] Configurando Laravel 13 + PHP 8.5 + Tailwind CSS v4.3 (:8000) ==="
cat >services/web-laravel/.env <<EOF
APP_NAME=${APP_NAME}
APP_ENV=${APP_ENV}
APP_KEY=${LARAVEL_APP_KEY}
APP_DEBUG=${APP_DEBUG}
APP_URL=${APP_URL}
SESSION_DRIVER=file
SESSION_LIFETIME=480
CACHE_STORE=file
NODE_API_URL=${NODE_API_URL}
PYTHON_API_URL=${PYTHON_API_URL}
NODE_PUBLIC_WS_URL=${NODE_PUBLIC_WS_URL}
JWT_SECRET=${JWT_SECRET}
INTERNAL_SERVICE_KEY=${INTERNAL_SERVICE_KEY}
SERVICE_HTTP_TIMEOUT=2
DEFAULT_TENANT_SLUG=${DEFAULT_TENANT_SLUG}
EOF

(cd services/web-laravel && composer install --no-interaction --prefer-dist && npm install && npm run build)
chmod -R 775 services/web-laravel/storage services/web-laravel/bootstrap/cache

echo "=== Entorno configurado correctamente. Ejecuta ahora: bash scripts/ubuntu-24.04-migrate-seed.sh ==="
