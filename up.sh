#!/usr/bin/env bash
# ==============================================================================
# TripeaGo — Arranque Unificado en Una Sola Instrucción
# Uso:
#   bash up.sh                  # Auto-detecta Docker Compose o Ubuntu 24.04 nativo
#   bash up.sh --docker         # Fuerza arranque con Docker Compose
#   bash up.sh --native         # Fuerza instalación/configuración/migración/arranque nativo Ubuntu 24.04
#   bash up.sh --verify         # Arranca y ejecuta verificación integral CU-01..CU-18
#   bash up.sh --down           # Detiene los servicios
# ==============================================================================
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "${ROOT_DIR}"

MODE="auto"
RUN_VERIFY="false"
DO_DOWN="false"

for arg in "$@"; do
  case "${arg}" in
    --docker) MODE="docker" ;;
    --native) MODE="native" ;;
    --verify) RUN_VERIFY="true" ;;
    --down)   DO_DOWN="true" ;;
    -h|--help)
      echo "Uso: bash up.sh [--docker|--native] [--verify] [--down]"
      exit 0
      ;;
    *)
      echo "[ERROR] Opción no reconocida: ${arg}" >&2
      exit 1
      ;;
  esac
done

has_docker_compose() {
  command -v docker >/dev/null 2>&1 && docker compose version >/dev/null 2>&1
}

wait_for_url() {
  local name="$1"
  local url="$2"
  local retries="${3:-40}"
  for ((i = 1; i <= retries; i++)); do
    if curl -fsS --max-time 2 "${url}" >/dev/null 2>&1; then
      echo "[OK] ${name} disponible en ${url}"
      return 0
    fi
    sleep 2
  done
  echo "[WARN] ${name} tardó más de lo esperado en responder (${url})"
  return 1
}

if [[ "${DO_DOWN}" == "true" ]]; then
  if has_docker_compose; then
    docker compose down
  fi
  if [[ -d "${ROOT_DIR}/.runtime-logs" ]]; then
    for pidfile in "${ROOT_DIR}"/.runtime-logs/*.pid; do
      [[ -f "${pidfile}" ]] && kill "$(cat "${pidfile}")" 2>/dev/null || true
      rm -f "${pidfile}"
    done
  fi
  echo "=== Servicios TripeaGo detenidos ==="
  exit 0
fi

if [[ "${MODE}" == "auto" ]]; then
  if has_docker_compose; then
    MODE="docker"
  else
    MODE="native"
  fi
fi

echo "=================================================================="
echo " TripeaGo — Iniciando plataforma completa (modo: ${MODE})"
echo "=================================================================="

if [[ "${MODE}" == "docker" ]]; then
  [[ -f .env ]] || cp .env.example .env
  docker compose up -d --build
else
  # Modo nativo Ubuntu 24.04 LTS
  if ! command -v php >/dev/null 2>&1 || ! command -v node >/dev/null 2>&1 || ! command -v psql >/dev/null 2>&1 || ! command -v python3.14 >/dev/null 2>&1 || ! command -v redis-server >/dev/null 2>&1; then
    echo "=== Instalando stack base en Ubuntu 24.04 LTS ==="
    if [[ "${EUID}" -eq 0 ]]; then
      bash scripts/ubuntu-24.04-install.sh
    else
      sudo bash scripts/ubuntu-24.04-install.sh
    fi
  fi
  bash scripts/ubuntu-24.04-setup-env.sh
  bash scripts/ubuntu-24.04-migrate-seed.sh
  bash scripts/ubuntu-24.04-start.sh
fi

echo "=== Esperando healthchecks de los 4 servicios ==="
wait_for_url "API Laravel Auth (:8100)" "http://127.0.0.1:8100/health" 45
wait_for_url "API Node (:3001)" "http://127.0.0.1:3001/health" 45
wait_for_url "API Python (:8001)" "http://127.0.0.1:8001/health" 45
wait_for_url "Web Laravel (:8000)" "http://127.0.0.1:8000/health" 45

if [[ "${RUN_VERIFY}" == "true" ]]; then
  echo "=== Ejecutando verificación integral CU-01..CU-18 ==="
  bash scripts/verify-platform.sh
fi

echo ""
echo "=================================================================="
echo " TripeaGo está LISTO"
echo "------------------------------------------------------------------"
echo "  Web Laravel : http://localhost:8000"
echo "  API Auth    : http://localhost:8100/health"
echo "  API Node    : http://localhost:3001/health"
echo "  API Python  : http://localhost:8001/docs"
echo "------------------------------------------------------------------"
echo "  Cuentas seed (clave: TripeaGo2026!):"
echo "    Pasajero  : pasajero@tripeago.ve"
echo "    Chofer    : conductor@tripeago.ve"
echo "    Admin     : admin@tripeago.ve"
echo "=================================================================="
