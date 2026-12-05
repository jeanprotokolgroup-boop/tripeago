#!/usr/bin/env bash
# ==============================================================================
# TripeaGo — Instalación de Stack Nativo en Ubuntu 24.04.x LTS (Noble Numbat)
# Configura repositorios externos oficiales para:
#   - PHP 8.5 + extensiones (PPA Ondřej Surý) + Composer
#   - PostgreSQL 18 (Repositorio oficial PGDG noble-pgdg)
#   - Node.js 26.x LTS Lithium (NodeSource)
#   - Python 3.14 (PPA deadsnakes)
#   - Redis 8.12.0 (Repositorio oficial Redis / compilación de respaldo)
# Uso: sudo bash scripts/ubuntu-24.04-install.sh
# ==============================================================================
set -euo pipefail

if [[ "${EUID}" -ne 0 ]]; then
  echo "[ERROR] Ejecuta este script con sudo: sudo bash $0" >&2
  exit 1
fi

CODENAME="$(. /etc/os-release && echo "${VERSION_CODENAME}")"
echo "=== [1/7] Actualizando sistema base Ubuntu (${CODENAME}) ==="
apt-get update -y
apt-get install -y \
  ca-certificates curl gnupg lsb-release software-properties-common \
  git unzip jq build-essential pkg-config libssl-dev

echo "=== [2/7] Instalando PHP 8.5 + extensiones (PPA Ondřej Surý) ==="
LC_ALL=C.UTF-8 add-apt-repository -y ppa:ondrej/php
apt-get update -y
apt-get install -y \
  php8.5-cli php8.5-fpm php8.5-pgsql php8.5-curl php8.5-mbstring \
  php8.5-xml php8.5-zip php8.5-intl php8.5-bcmath
apt-get install -y php8.5-opcache || true

# Habilitar OPcache para CLI/FPM
cat >/etc/php/8.5/mods-available/99-tripeago-opcache.ini <<'EOF'
opcache.enable=1
opcache.enable_cli=1
opcache.memory_consumption=128
opcache.interned_strings_buffer=16
opcache.max_accelerated_files=10000
EOF
phpenmod -v 8.5 99-tripeago-opcache || true

if ! command -v composer >/dev/null 2>&1; then
  echo "Instalando Composer 2..."
  curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer
fi

echo "=== [3/7] Instalando PostgreSQL 18 (Repositorio oficial PGDG) ==="
install -d /usr/share/postgresql-common/pgdg
curl -fsSL -o /usr/share/postgresql-common/pgdg/apt.postgresql.org.asc \
  https://www.postgresql.org/media/keys/ACCC4CF8.asc
echo "deb [signed-by=/usr/share/postgresql-common/pgdg/apt.postgresql.org.asc] https://apt.postgresql.org/pub/repos/apt ${CODENAME}-pgdg main" \
  >/etc/apt/sources.list.d/pgdg.list
apt-get update -y
apt-get install -y postgresql-18 postgresql-client-18
systemctl enable --now postgresql

echo "=== [4/7] Instalando Node.js 26.x LTS (NodeSource) ==="
curl -fsSL https://deb.nodesource.com/setup_26.x | bash -
apt-get install -y nodejs

echo "=== [5/7] Instalando Python 3.14 (PPA deadsnakes) ==="
add-apt-repository -y ppa:deadsnakes/ppa
apt-get update -y
apt-get install -y python3.14 python3.14-venv python3.14-dev

echo "=== [6/7] Instalando Redis 8.12.0 ==="
curl -fsSL https://packages.redis.io/gpg | gpg --dearmor -o /usr/share/keyrings/redis-archive-keyring.gpg
chmod 644 /usr/share/keyrings/redis-archive-keyring.gpg
echo "deb [signed-by=/usr/share/keyrings/redis-archive-keyring.gpg] https://packages.redis.io/deb ${CODENAME} main" \
  >/etc/apt/sources.list.d/redis.list
apt-get update -y
# Instala la versión exacta 8.12.0 si está publicada en el repo APT; si no, instala la serie 8.x disponible
apt-get install -y "redis=6:8.12.0-*" || apt-get install -y redis-server
systemctl enable --now redis-server

echo "=== [7/7] Verificando versiones instaladas ==="
php -v | head -n 1
composer --version
psql --version
node -v
npm -v
python3.14 --version
redis-server --version
echo "=== Instalación de stack en Ubuntu 24.04 LTS completada ==="
