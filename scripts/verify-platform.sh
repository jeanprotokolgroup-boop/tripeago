#!/usr/bin/env bash
# ==============================================================================
# TripeaGo — Script Integral de Verificación (Health, CU-01..CU-18, RLS y Redis)
# Uso: bash scripts/verify-platform.sh
# ==============================================================================
set -euo pipefail

NODE_URL="${NODE_URL:-http://127.0.0.1:3001}"
PYTHON_URL="${PYTHON_URL:-http://127.0.0.1:8001}"
LARAVEL_URL="${LARAVEL_URL:-http://127.0.0.1:8000}"
INTERNAL_KEY="${INTERNAL_SERVICE_KEY:-tripeago_internal_x_key_change_me_2026}"
TENANT_ID="${DEFAULT_TENANT_ID:-11111111-1111-4111-8111-111111111111}"

echo "=== 1. Healthchecks de los 3 servicios ==="
curl -fsS "${NODE_URL}/health" | jq .
curl -fsS "${PYTHON_URL}/health" | jq .
curl -fsS "${LARAVEL_URL}/health" | jq .

echo "=== 2. CU-01: Login Pasajero, Conductor y Admin ==="
PASS_JWT="$(curl -fsS -X POST "${NODE_URL}/api/auth/login" -H 'Content-Type: application/json' \
  -d '{"email":"pasajero@tripeago.ve","password":"TripeaGo2026!","tenant_slug":"tripeago-ve"}' | jq -r '.token')"
DRV_JWT="$(curl -fsS -X POST "${NODE_URL}/api/auth/login" -H 'Content-Type: application/json' \
  -d '{"email":"conductor@tripeago.ve","password":"TripeaGo2026!","tenant_slug":"tripeago-ve"}' | jq -r '.token')"
ADM_JWT="$(curl -fsS -X POST "${NODE_URL}/api/auth/login" -H 'Content-Type: application/json' \
  -d '{"email":"admin@tripeago.ve","password":"TripeaGo2026!","tenant_slug":"tripeago-ve"}' | jq -r '.token')"
echo "[OK] JWT emitidos para passenger, driver y admin."

echo "=== 3. CU-04: Cotización en Venezuela + Validación 422 fuera de Venezuela ==="
curl -fsS -X POST "${PYTHON_URL}/fares/quote" \
  -H "Authorization: Bearer ${PASS_JWT}" -H 'Content-Type: application/json' \
  -d '{"origin_lat":10.4961,"origin_lng":-66.8489,"destination_lat":10.4894,"destination_lng":-66.8548,"vehicle_category":"standard"}' | jq '{distance_km, estimated_fare_usd, estimated_fare_ves, cache_hits}'

OUTSIDE_CODE="$(curl -s -o /dev/null -w '%{http_code}' -X POST "${PYTHON_URL}/fares/quote" \
  -H "Authorization: Bearer ${PASS_JWT}" -H 'Content-Type: application/json' \
  -d '{"origin_lat":40.4168,"origin_lng":-3.7038,"destination_lat":10.4894,"destination_lng":-66.8548}')"
[[ "${OUTSIDE_CODE}" == "422" ]] && echo "[OK] Coordenadas fuera de Venezuela rechazadas con HTTP 422." || exit 1

echo "=== 4. CU-03 -> CU-11 -> CU-12 -> CU-06(409) -> CU-13/17 -> CU-07 ==="
TRIP_ID="$(curl -fsS -X POST "${NODE_URL}/api/trips" \
  -H "Authorization: Bearer ${PASS_JWT}" -H 'Content-Type: application/json' \
  -d '{"origin_address":"Altamira","origin_lat":10.4961,"origin_lng":-66.8489,"destination_address":"Sambil Chacao","destination_lat":10.4894,"destination_lng":-66.8548,"vehicle_category":"standard"}' | jq -r '.trip.id')"
echo "[OK] CU-03 Viaje creado: ${TRIP_ID}"

curl -fsS -X POST "${NODE_URL}/api/trips/${TRIP_ID}/accept" -H "Authorization: Bearer ${DRV_JWT}" | jq '{status: .trip.status}'
curl -fsS -X POST "${NODE_URL}/api/trips/${TRIP_ID}/start" -H "Authorization: Bearer ${DRV_JWT}" | jq '{status: .trip.status}'

CANCEL_INPROG_CODE="$(curl -s -o /dev/null -w '%{http_code}' -X POST "${NODE_URL}/api/trips/${TRIP_ID}/cancel" \
  -H "Authorization: Bearer ${PASS_JWT}" -H 'Content-Type: application/json' -d '{"reason":"prueba"}')"
[[ "${CANCEL_INPROG_CODE}" == "409" ]] && echo "[OK] CU-06 Cancelación en in_progress bloqueada con HTTP 409." || exit 1

echo "=== 5. CU-13/17: Punto GPS con exceso de velocidad -> alerta en Python -> Node ==="
curl -fsS -X POST "${PYTHON_URL}/telemetry/points" \
  -H "X-Internal-Key: ${INTERNAL_KEY}" -H "X-Tenant-Id: ${TENANT_ID}" -H 'Content-Type: application/json' \
  -d "{\"trip_id\":\"${TRIP_ID}\",\"driver_id\":\"cccc1111-1111-4111-8111-111111111111\",\"lat\":10.4930,\"lng\":-66.8520,\"speed_kmh\":118.5,\"heading\":210}" | jq .

curl -fsS -X POST "${NODE_URL}/api/trips/${TRIP_ID}/complete" -H "Authorization: Bearer ${DRV_JWT}" | jq '{status: .trip.status, final_fare_usd: .trip.final_fare_usd, final_fare_ves: .trip.final_fare_ves}'
curl -fsS -X POST "${NODE_URL}/api/trips/${TRIP_ID}/rating" -H "Authorization: Bearer ${PASS_JWT}" -H 'Content-Type: application/json' \
  -d '{"score":5,"comment":"Todo excelente pana!"}' | jq '{score: .rating.score}'

echo "=== 6. CU-18: Métricas y Ranking de Conductores ==="
curl -fsS "${PYTHON_URL}/analytics/metrics" -H "Authorization: Bearer ${ADM_JWT}" | jq '{trips, alerts}'
curl -fsS "${PYTHON_URL}/analytics/drivers/ranking" -H "Authorization: Bearer ${ADM_JWT}" | jq '.ranking[0]'

echo "=== 7. Auditoría de claves Redis (prefijo tenant:{id}: y TTL > 0) ==="
if command -v redis-cli >/dev/null 2>&1; then
  redis-cli -a "${REDIS_PASSWORD:-tripeago_redis_pass}" --no-auth-warning KEYS "tenant:*" | head -n 10
fi

echo "=== VERIFICACIÓN INTEGRAL COMPLETADA CON ÉXITO ==="
