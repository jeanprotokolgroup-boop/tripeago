# TripeaGo — *"Resuelve en un toque, tripeátelo sin prisa - v2"*

Plataforma Full-Stack multitenant de telemetría GPS y gestión de viajes en Venezuela, diseñada para **Ubuntu 24.04.x LTS** (*Noble Numbat*), **Docker Compose** y **Render**.

## Stack Tecnológico
| Capa | Puerto | Tecnologías y Versiones |
|---|---|---|
| **Frontend / Orquestación** | `:8000` | Laravel `13.x` + PHP `8.5` (OPcache), Blade, Tailwind CSS `v4.3`, Leaflet + OpenStreetMap, Socket.IO Client `4.8.4` |
| **Identidad, Viajes y WSS** | `:3001` | Node.js `26.x LTS` (*Lithium*), Express `5.3.0`, Socket.IO `4.8.x`, `@socket.io/redis-adapter` |
| **Cotización, Telemetría y Analítica** | `:8001` | Python `3.14`, FastAPI `0.165.1`, Pydantic `2.14.x`, Uvicorn, `httpx` (Nominatim, OSRM, tasa BCV) |
| **Base de Datos** | `:5432` | PostgreSQL `18` con `FORCE ROW LEVEL SECURITY` y roles **Single Writer** (`tripeago_node`, `tripeago_python`) |
| **Almacén Temporal** | `:6379` | Redis `8.12.0` con TTL estricto y prefijo `tenant:{tenant_id}:...` |

## Principios Arquitectónicos Aplicados
1. **Laravel solo consume y presenta**: sin modelos Eloquent de dominio, sin conexión a PostgreSQL ni Redis; consume Node y Python vía HTTP con timeout de `2 s` y `X-Internal-Key`.
2. **JWT en sesión de servidor + Socket Token efímero**: Node emite el JWT (`sub`, `role`, `tenant_id`). Laravel lo guarda en sesión de servidor (nunca expuesto al JS del navegador) y solicita a Node un `socket_token` de `5 min` para conectar Leaflet + Socket.IO Client directamente a Node por WSS (`trip:location`, `admin:alert`).
3. **Single Writer en PostgreSQL 18**:
   - `tripeago_node`: escribe `tenants`, `users`, `driver_profiles`, `vehicles`, `trips`, `ratings` (solo lectura en telemetría).
   - `tripeago_python`: escribe `telemetry_points`, `trip_events` (solo lectura en tablas de negocio).
4. **Aislamiento Multitenant**: `FORCE ROW LEVEL SECURITY` con `current_setting('app.tenant_id', true)::uuid` en BD y prefijo `tenant:{tenant_id}:...` + TTL en Redis.

---

## Arranque Rápido (Una Sola Instrucción)

### En Ubuntu 24.04 LTS / Linux / macOS / WSL2
```bash
# Auto-detecta Docker Compose o despliega nativo en Ubuntu 24.04 LTS (instala, configura, migra, seed y arranca)
bash up.sh
```
Opciones útiles:
- `bash up.sh --verify` → Levanta todo y ejecuta automáticamente las pruebas `CU-01`–`CU-18`.
- `bash up.sh --docker` → Fuerza arranque con Docker Compose.
- `bash up.sh --native` → Fuerza instalación/migración/arranque nativo en Ubuntu 24.04 LTS.
- `bash up.sh --down` → Detiene todos los servicios.

### En Windows (PowerShell + Docker Desktop)
```powershell
.\up.ps1
```
*(Usa `.\up.ps1 -Verify` para levantar + verificar, o `.\up.ps1 -Down` para detener).*

Servicios disponibles:
- **App Web Laravel**: `http://localhost:8000`
- **Node.js API & WSS**: `http://localhost:3001/health`
- **Python FastAPI Docs**: `http://localhost:8001/docs`

---

## Cuentas Seed (`TripeaGo Venezuela` — slug `tripeago-ve`)
Contraseña común: `TripeaGo2026!`
- **Pasajero**: `pasajero@tripeago.ve`
- **Conductor aprobado (Toyota Corolla `AB482CD`)**: `conductor@tripeago.ve`
- **Conductor pendiente (para CU-15)**: `pendiente@tripeago.ve`
- **Administrador**: `admin@tripeago.ve`

---

## Pruebas Funcionales, RLS, Redis y Resiliencia

### 1. Verificación automatizada (`CU-01`–`CU-18`)
```bash
bash scripts/verify-platform.sh
```
O importa `postman/TripeaGo.postman_collection.json` y `postman/TripeaGo.postman_environment.json` en Postman y ejecuta las carpetas en orden `00` → `04`.

### 2. Verificación de Aislamiento RLS (PostgreSQL 18)
```bash
psql "postgresql://tripeago_node:tripeago_node_pass@127.0.0.1:5432/tripeago" -f database/verify_rls.sql
```
Confirma:
- Sin `app.tenant_id`: `0` filas visibles.
- Con `app.tenant_id = '11111111-1111-4111-8111-111111111111'`: solo registros de **TripeaGo Venezuela**.
- Con `app.tenant_id = '22222222-2222-4222-8222-222222222222'`: solo registros de **Guayana Express**.
- Inserción cruzada de tenant bloqueada por `WITH CHECK` RLS.

### 3. Verificación de Redis (`tenant_id` y TTL)
```bash
redis-cli -a tripeago_redis_pass --no-auth-warning KEYS "tenant:*"
redis-cli -a tripeago_redis_pass --no-auth-warning TTL "tenant:11111111-1111-4111-8111-111111111111:cache:bcv_rate"
```

### 4. Prueba de Caída de Redis (Resiliencia)
```bash
docker compose stop redis        # o: sudo systemctl stop redis-server
curl -s http://localhost:8001/health
curl -s http://localhost:3001/health
# Cotizar y hacer login siguen operando sin perder datos de PostgreSQL
docker compose start redis       # o: sudo systemctl start redis-server
```

### 5. Prueba de Caída de Python (Cola de Reintento GPS en Redis)
```bash
docker compose stop api-python
# Mientras un viaje está in_progress, el chofer sigue emitiendo trip:location por WSS:
# el pasajero sigue viendo el mapa en vivo y Node encola los puntos en:
redis-cli -a tripeago_redis_pass --no-auth-warning LLEN "tenant:11111111-1111-4111-8111-111111111111:telemetry:retry_queue"
# Al levantar Python nuevamente, el worker de PythonClient drena la cola hacia POST /telemetry/points:
docker compose start api-python
```
