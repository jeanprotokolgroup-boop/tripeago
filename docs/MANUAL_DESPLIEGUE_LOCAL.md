# Manual de Despliegue Local — TripeaGo

Guía paso a paso para clonar, configurar y levantar en tu equipo los **6 procesos completos** de **TripeaGo** (Base de Datos, Caché, API de Autenticación, API Core + WebSockets, API de Tarifas/Telemetría y Web Principal) mediante Docker Compose.

---

## 1. Requisitos previos

Antes de iniciar, asegúrate de contar con lo siguiente en tu equipo:

* **Git** instalado.
* **Docker**:
  * **Windows 10/11**: Docker Desktop con backend **WSL 2** activado.
  * **Linux / macOS**: Docker Engine + plugin `docker compose` (v2).
* **Puertos libres en el equipo**: `8000`, `8100`, `3001`, `8001`, `5432` y `6379`.
  * *Nota:* Si ya tienes un servidor PostgreSQL local usando el puerto `5432`, cambia `POSTGRES_HOST_PORT=5433` dentro del archivo `.env`.

---

## 2. Clonar y preparar el proyecto

Abre una terminal (**PowerShell** en Windows o **Bash** en Linux/macOS) y ejecuta:

```powershell
git clone https://github.com/jeanprotokolgroup-boop/tripeago.git
cd tripeago
```

El archivo `.env.example` incluye las variables listas para desarrollo local. Los scripts de arranque (`up.ps1` y `up.sh`) copian `.env.example` a `.env` automáticamente si aún no existe; si deseas crearlo manualmente antes de arrancar:

```powershell
# Windows PowerShell
Copy-Item .env.example .env

# Linux / macOS
cp .env.example .env
```

---

## 3. Levantar todos los procesos del programa

### Opción A — Windows (PowerShell) con `up.ps1` *(recomendado)*

```powershell
.\up.ps1
```

> Si PowerShell bloquea la ejecución de scripts por política de seguridad, ejecuta:
>
> ```powershell
> powershell -ExecutionPolicy Bypass -File .\up.ps1
> ```

**Qué realiza automáticamente este comando:**
1. Abre **Docker Desktop** si está cerrado y espera hasta que el motor esté disponible.
2. Genera `.env` desde `.env.example` si no existe.
3. Construye y levanta los 6 contenedores definidos en `docker-compose.yml`.
4. Aplica las migraciones y semillas iniciales de PostgreSQL 18 (`001` a `005`) al crear el volumen de datos.
5. Verifica el endpoint `/health` de las 4 aplicaciones antes de finalizar.

### Opción B — Linux / macOS / WSL2 con `up.sh`

```bash
bash up.sh
```

### Opción C — Comando Docker Compose directo (cualquier SO)

```bash
docker compose up -d --build
```

*(La primera compilación puede tardar entre 2 y 4 minutos mientras descarga imágenes base y dependencias; los arranques posteriores toman solo unos segundos).*

---

## 4. Procesos levantados y URLs de acceso

Al finalizar el arranque quedan activos **6 servicios** en red interna con los siguientes puertos expuestos:

| Contenedor | Proceso / Stack | Puerto | URL de acceso / Verificación |
| :--- | :--- | :---: | :--- |
| `tripeago-web-laravel` | Web Principal (Laravel 13 + Blade + Leaflet OSM) | `8000` | http://localhost:8000 |
| *(Centro Demo)* | Acceso 1 clic por rol y monitor en vivo | `8000` | http://localhost:8000/demo |
| `tripeago-api-laravel` | API de Autenticación (Laravel 12 / PHP 8.5) | `8100` | http://localhost:8100/health |
| `tripeago-api-node` | API Core + WebSockets GPS (Node 26 / Express 5 / Socket.IO) | `3001` | http://localhost:3001/health |
| `tripeago-api-python` | API Tarifas y Telemetría (Python 3.14 / FastAPI) | `8001` | http://localhost:8001/docs |
| `tripeago-postgres` | Base de Datos PostgreSQL 18 (esquema de 7 tablas) | `5432` | Interno (`tripeago_db`) |
| `tripeago-redis` | Caché TTL, sesiones y Rate Limit (Redis 8.12) | `6379` | Interno |

---

## 5. Cuentas precargadas para pruebas

Puedes iniciar sesión con **1 clic** desde http://localhost:8000/demo o de forma manual en http://localhost:8000/login.

**Contraseña única para todas las cuentas demo:** `TripeaGo2026!`

| Rol | Correo principal | Cuenta alterna / Notas |
| :--- | :--- | :--- |
| **Pasajero** | `pasajero@tripeago.ve` | María Alejandra Rojas (alterna: `sofia@tripeago.ve`) |
| **Chofer Carro (aprobado)** | `conductor@tripeago.ve` | Carlos Mendoza — Toyota Corolla (`AB482CD`) |
| **Chofer Moto (aprobado)** | `luis.herrera@tripeago.ve` | Luis Herrera — Bera SBR 150 (`AA731K`) |
| **Chofer Pendiente** | `pendiente@tripeago.ve` | Para probar aprobación desde Admin (alterna: `elena.marquez@tripeago.ve`) |
| **Administrador** | `admin@tripeago.ve` | Anaicelys Brito (alterna: `wladimir@tripeago.ve`) |

> **Tip para probar tiempo real (GPS WSS):** abre la sesión de **Pasajero** en una ventana normal del navegador y la sesión de **Chofer** o **Administrador** en una ventana en **modo Incógnito**.

---

## 6. Comandos de operación diaria

* **Ver estado de los 6 contenedores:**
  ```powershell
  docker compose ps
  ```
* **Ver logs en vivo (todos los servicios o uno específico):**
  ```powershell
  docker compose logs -f
  docker compose logs -f api-node
  ```
* **Ejecutar verificación automática de la plataforma** (`scripts/verify-platform.sh`):
  ```powershell
  # Windows (requiere Git Bash o WSL)
  .\up.ps1 -Verify

  # Linux / macOS
  bash up.sh --verify
  ```
* **Detener todos los procesos (conservando la base de datos):**
  ```powershell
  .\up.ps1 -Down            # Windows
  docker compose down       # Cualquier SO
  ```
* **Reinicio limpio de la base de datos** *(borra datos actuales y re-ejecuta las migraciones y semillas `001`–`005` desde cero)*:
  ```powershell
  docker compose down -v
  .\up.ps1
  ```
* **Actualizar el entorno después de descargar cambios con `git pull`:**
  ```powershell
  git pull
  .\up.ps1
  ```

---

## 7. Solución rápida de problemas comunes

1. **Error `failed to connect to the docker API ... dockerDesktopLinuxEngine`:**
   Docker Desktop está cerrado o aún está iniciando. Ábrelo manualmente, espera a que muestre **Engine running** y vuelve a ejecutar `.\up.ps1`.
2. **Error de puerto ocupado en `5432` (PostgreSQL):**
   Abre `.env`, cambia `POSTGRES_HOST_PORT=5432` por `POSTGRES_HOST_PORT=5433` y vuelve a ejecutar `.\up.ps1`.
3. **Advertencia de que algún servicio tardó más en responder al primer arranque:**
   Es normal cuando un contenedor aún está terminando su inicialización. Espera 15–20 segundos y valida con `docker compose ps` o `docker compose logs -f <servicio>`.
4. **Cambios de código o esquema SQL que no se reflejan:**
   Ejecuta `docker compose up -d --build`. Si se modificaron migraciones SQL en `database/migrations/`, ejecuta `docker compose down -v` seguido de `.\up.ps1`.
