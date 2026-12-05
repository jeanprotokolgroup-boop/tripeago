#!/usr/bin/env bash
# ==============================================================================
# TripeaGo — Arranque de los 3 Servicios en Ubuntu 24.04 LTS
#   - api-node    -> :3001
#   - api-python  -> :8001
#   - web-laravel -> :8000
# Uso: bash scripts/ubuntu-24.04-start.sh
# ==============================================================================
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
LOG_DIR="${ROOT_DIR}/.runtime-logs"
mkdir -p "${LOG_DIR}"

echo "=== Iniciando TripeaGo API Node (:3001) ==="
(cd "${ROOT_DIR}/services/api-node" && nohup node src/server.js >"${LOG_DIR}/api-node.log" 2>&1 & echo $! >"${LOG_DIR}/api-node.pid")

echo "=== Iniciando TripeaGo API Python (:8001) ==="
(cd "${ROOT_DIR}/services/api-python" && nohup .venv/bin/uvicorn app.main:app --host 0.0.0.0 --port 8001 >"${LOG_DIR}/api-python.log" 2>&1 & echo $! >"${LOG_DIR}/api-python.pid")

echo "=== Iniciando TripeaGo Web Laravel (:8000) ==="
(cd "${ROOT_DIR}/services/web-laravel" && nohup php artisan serve --host=0.0.0.0 --port=8000 >"${LOG_DIR}/web-laravel.log" 2>&1 & echo $! >"${LOG_DIR}/web-laravel.pid")

sleep 2
echo "=== Servicios en ejecución ==="
echo "  Laravel UI  : http://localhost:8000"
echo "  Node API/WS : http://localhost:3001/health"
echo "  Python API  : http://localhost:8001/health"
echo "Logs en: ${LOG_DIR}"
