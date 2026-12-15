# Guía de Defensa del Proyecto — TripeaGo

Documento maestro para que cada integrante del equipo defienda **TripeaGo** con solidez técnica, dominio funcional, justificación de arquitectura y respuestas preparadas ante preguntas exigentes del jurado o clientes.

---

## 1. Propuesta de Valor: ¿Por qué TripeaGo es una excelente opción?

**TripeaGo** no es un prototipo genérico clonado; es una **plataforma web de movilidad urbana diseñada específicamente para la realidad operativa, económica y legal de Ciudad Guayana y Venezuela**.

### 6 Diferenciadores Competitivos Clave

1. **Arquitectura de Microservicios Políglota con Patrón *Single Writer*:**
   Cada responsabilidad corre en la tecnología más eficiente (`PHP/Laravel` para identidad y portal web, `Node.js/Socket.IO` para estado de viajes y WebSockets, `Python/FastAPI` para cálculos geográficos, tarifas y analítica), garantizando un único dueño de escritura por tabla en PostgreSQL 18 y evitando colisiones o bloqueos cruzados.
2. **Adaptación Nativa al Mercado Venezolano (USD / Bs BCV + P2P):**
   Cotiza simultáneamente en dólares (`USD`) y bolívares (`Bs`) usando tasa BCV con caché en Redis, admite pagos directos **P2P** (Pago Móvil, transferencia, efectivo o verdes) sin intermediación financiera bancaria ni comisiones de pasarelas extranjeras bloqueadas, e incluye categorías locales (*Moto Al Tiro*, *TripeaGo Auto*, *Full Equipo*, *Camionetón*).
3. **Tiempo Real Realista por Calles (WSS + OSRM + OSM):**
   A diferencia de demos que dibujan líneas rectas sobre el mapa, TripeaGo traza y proyecta recorridos GPS sobre la geometría real de las calles mediante **OSRM / OpenStreetMap**, con soporte de vista **Satélite Híbrido**, buscador/geocodificador en Venezuela y recálculo automático si el pasajero cambia de destino o reporta una alerta en ruta.
4. **Seguridad por Diseño y Marco Legal Venezolano Integrado:**
   Autenticación JWT HS256 compartida con sesión cifrada en servidor (el navegador nunca expone tokens internos al consumir APIs vía `ServiceClients`), recuperación de clave con código OTP de 6 dígitos en Redis, límites de intentos (`rate limit`), y módulo legal completo (*Términos y Condiciones*, *Política de Privacidad Art. 60 CRBV*, *Aviso Legal*) más declaración jurada del conductor.
5. **100% Open Source y Sin Dependencia de Licencias Privativas:**
   No requiere pagar APIs comerciales de mapas por volumen de clics (Google Maps API) gracias a OpenStreetMap, Nominatim, OSRM y Esri/CARTO, reduciendo drásticamente el costo operativo mensual (OPEX) desde el día uno.
6. **Portabilidad y Despliegue Reproducible en 1 Comando:**
   Todo el ecosistema (6 contenedores + migraciones SQL + semillas de prueba + verificación integral) levanta localmente con `.\up.ps1` / `bash up.sh`, funciona nativamente en Ubuntu 24.04 (`systemd`) y se despliega en la nube (Render) mediante `Dockerfile` multi-etapa.

---

## 2. Justificación Técnica del Stack: ¿Por qué se escogió cada herramienta?

| Herramienta / Servicio | Rol en TripeaGo | ¿Por qué se escogió esta opción frente a otras? |
| :--- | :--- | :--- |
| **PostgreSQL 18** (`tripeago-postgres`) | Base de datos relacional única (7 tablas: `users`, `driver_profiles`, `vehicles`, `trips`, `ratings`, `telemetry_points`, `trip_events`) | Máxima integridad referencial (`ACID`), restricciones `CHECK` nativas (rangos GPS de Venezuela, estados válidos de viaje, puntajes `1..5`), `JSONB` para metadatos de alertas, UUIDv4 con `pgcrypto`, modelo **Single-Tenant** limpio sin sobreingeniería y alto rendimiento para series de telemetría. |
| **Redis 8.12** (`tripeago-redis`) | Caché TTL, rate limiting, códigos OTP y configuración dinámica de tarifas | Respuestas en sub-milisegundos. Evita saturar APIs externas (tasa BCV cada 30 min, rutas OSRM 1 h, geocodificación 24 h), protege `/login` contra fuerza bruta, gestiona OTP de recuperación (10 min TTL) y almacena tarifas configurables sin reiniciar servicios. Degrada con gracia si no está disponible. |
| **Laravel 13 Web** (`web-laravel`, `:8000`) | Portal SSR (Blade + Tailwind CSS v4 + Leaflet) y capa BFF | Ecosistema maduro y productivo para interfaces limpias multi-rol (Pasajero, Chofer, Admin), protección CSRF automática, manejo seguro de sesión en servidor y llamadas HTTP **en paralelo** (`Http::pool`) mediante `ServiceClients` para cargar dashboards sin latencia acumulada. |
| **Laravel 12 Auth API** (`api-laravel`, `:8100`) | Servicio dedicado de Identidad, Registro, JWT, OTP y Auditoría | Separa la lógica de autenticación del núcleo de viajes (`Single Writer` sobre `users`). Emite JWT HS256 firmado y `socket_token` efímeros de 5 minutos para WebSockets, protegiendo las credenciales y centralizando políticas de acceso y auditoría. |
| **Node.js 26 + Express 5 + Socket.IO** (`api-node`, `:3001`) | API Core de viajes, máquina de estados, flota en vivo y servidor WebSockets (WSS) | Modelo dirigido por eventos ideal para miles de conexiones persistentes de baja latencia (`trip:location`, `trip:status`, `driver:location`, `admin:alert`). Garantiza transiciones transaccionales con `SELECT ... FOR UPDATE` en PostgreSQL evitando que dos choferes tomen la misma carrera. |
| **Python 3.14 + FastAPI** (`api-python`, `:8001`) | Cotizador USD/Bs, enrutamiento OSRM/Nominatim, telemetría GPS, detección de anomalías y analítica | Ecosistema líder para cálculo numérico, geoespacial y ciencia de datos. Validación estricta con Pydantic v2, concurrencia `async`/`httpx`, documentación Swagger automática (`/docs`) y ejecución limpia de reglas de telemetría (exceso de velocidad, desvío de ruta, pérdida de señal). |
| **Leaflet + OpenStreetMap + OSRM + Esri** | Mapas interactivos, buscador de calles en Venezuela, geocodificación inversa y rutas | Ligero (~42 KB), sin costos por tarjeta de crédito ni cuotas agresivas de Google Maps. Combina capa satelital híbrida realista con calles OpenStreetMap, autocompletado local instantáneo de Ciudad Guayana (Alta Vista, Unare, San Félix) y trazado por vías reales. |
| **Docker Compose + GitHub + Render** | Orquestación reproducible local y despliegue continuo | Elimina el clásico *"en mi máquina sí funciona"*. Garantiza paridad entre Windows/macOS/Linux en desarrollo, servidores Ubuntu 24.04 y contenedores en la nube con compilación automática. |

---

## 3. Guía de Defensa por Rol del Equipo

Usa el bloque correspondiente según la parte que deba exponer cada integrante:

### 1) Líder Técnico / Arquitectura
* **Mensaje central:** *"Separamos el sistema por dominio de datos usando una arquitectura de microservicios con patrón Single Writer sobre PostgreSQL 18 y comunicación autenticada vía JWT + X-Internal-Key."*
* **Puntos clave:** Explicar que cada servicio tiene responsabilidades estrictas (Auth no toca viajes, Node no calcula telemetría, Python no altera estados de carreras, Web Laravel nunca se conecta directo a BD ni Redis sino a través de `ServiceClients`).

### 2) Responsable de Base de Datos
* **Mensaje central:** *"Diseñamos un esquema relacional normalizado de 7 tablas en PostgreSQL 18 con reglas de negocio blindadas directamente en el motor."*
* **Puntos clave:** `CHECK` geográfico de Venezuela (`lat 0.6..12.2`, `lng -73.4..-59.8`) para rechazar coordenadas inválidas, integridad referencial `ON DELETE RESTRICT/CASCADE`, bloqueos pesimistas (`FOR UPDATE`) en asignación de viajes, índices compuestos por estado y fecha, y migración idempotente automática desde `001` hasta `005`.

### 3) Responsable de Seguridad y Autenticación
* **Mensaje central:** *"Aplicamos defensa en profundidad: credenciales bcrypt, tokens JWT en sesión de servidor, socket tokens efímeros, rate limiting y cumplimiento legal venezolano."*
* **Puntos clave:** Explicar que el navegador jamás manipula el JWT principal (lo resguarda `web-laravel`), que los WebSockets usan un `socket_token` de corta duración (5 min), la recuperación de clave vía código OTP en Redis con máximo 5 intentos, y la validación de formularios/avatares SVG/Base64 contra XSS.

### 4) Responsable de Core de Viajes y Tiempo Real (Node.js / Socket.IO)
* **Mensaje central:** *"La máquina de estados en `api-node` garantiza consistencia ante concurrencia y sincronización instantánea en 3 pantallas a la vez."*
* **Puntos clave:** Flujo `requested → accepted → in_progress → completed` (más `cancelled` permitido en cualquier fase activa), prevención de condiciones de carrera cuando dos choferes aceptan al mismo tiempo, cambio de ruta en caliente (`PATCH /api/trips/:id/route`) con recotización automática y emisión de eventos en tiempo real al pasajero, chofer y mapa de Central Admin.

### 5) Responsable de Tarifas, Telemetría y Analítica (Python / FastAPI)
* **Mensaje central:** *"Python centraliza la inteligencia operativa: calcula distancias reales por calles, convierte tarifas BCV, audita cada punto GPS y detecta anomalías automáticamente."*
* **Puntos clave:** Uso de OSRM + fallback Haversine, caché Redis de rutas/BCV con degradación segura, cálculo configurable por admin (`/fares/config`: tarifa mínima, distancia base en metros, `$/km`, `$/metro` y recargos nocturnos/feriados), detección de exceso de velocidad, pérdida de señal, desvíos y alertas manuales en ruta (`6b`).

### 6) Responsable de Frontend UX/UI y Mapas (Laravel Blade + Tailwind + Leaflet)
* **Mensaje central:** *"Construimos una interfaz unificada fiel al diseño Figma con identidad caribeña venezolana, adaptable a móvil y escritorio, sobre mapas reales de Alta Vista y Puerto Ordaz."*
* **Puntos clave:** Mapa satelital híbrido + capas OpenStreetMap, autocompletado de calles + selección táctil en mapa con localidad GPS legible, simulador de viaje por calles reales (no lineal), Studio de Avatar para pasajeros/conductores, Centro Demo de 1 clic (`/demo`) y vistas legales integradas.

### 7) Responsable de DevOps, QA y Despliegue
* **Mensaje central:** *"TripeaGo se levanta en menos de 3 minutos en cualquier equipo con un solo comando y cuenta con scripts automatizados de verificación integral."*
* **Puntos clave:** Contenedores aislados con healthchecks (`/health`), `up.ps1` / `up.sh` con auto-preparación de entorno, pruebas de punta a punta `verify-platform.sh`, soporte para servicio `systemd` en Ubuntu 24.04 y despliegue continuo en la nube.

---

## 4. Banco de 18 Preguntas Difíciles y Respuestas Modelo (Q&A)

### Arquitectura y Escalabilidad

**P1. ¿Por qué usar 3 backends (Laravel, Node y Python) en lugar de un solo monolito en Laravel o Node?**
> *Respuesta:* Cada tecnología resuelve un problema distinto de forma óptima: Laravel acelera la interfaz web, autenticación y seguridad HTTP; Node.js + Socket.IO maneja conexiones WebSocket persistentes sin bloqueo; y Python/FastAPI domina cálculo geográfico, telemetría y analítica. Además, están desacoplados: si mañana aumenta el tráfico GPS en tiempo real, podemos escalar horizontalmente solo `api-python` y `api-node` sin tocar el resto del sistema.

**P2. ¿No introduce latencia que `web-laravel` consulte a 3 servicios internos para armar una vista?**
> *Respuesta:* No, porque `ServiceClients::parallel()` ejecuta las consultas **concurrentemente** mediante `curl_multi` (`Http::pool`), por lo que el tiempo total es el de la respuesta más lenta (usualmente < 50 ms en red Docker local) con timeout estricto de 2 s y caché Redis para datos externos (BCV, rutas, geocodificación).

**P3. ¿Qué pasa si se cae Redis?**
> *Respuesta:* El sistema **no se detiene**. Tanto Python (`CacheService`) como Node (`redisStore`) y Laravel implementan degradación controlada (*graceful degradation*): ante un fallo de Redis, hacen fallback transparente a las fuentes directas o memoria local sin tumbar la solicitud del usuario.

**P4. ¿Por qué el proyecto es Single-Tenant y no Multi-Tenant con RLS?**
> *Respuesta:* Evaluamos ambos enfoques y optamos por un modelo **Single-Tenant** limpio porque TripeaGo opera como una plataforma unificada nacional bajo una sola administración centralizada (`TripeaGo C.A.`). Eliminar RLS y `tenant_id` redujo la complejidad de consultas, simplificó migraciones y eliminó riesgos de errores de contexto por sesión, manteniendo el control de acceso estrictamente por roles (`passenger`, `driver`, `admin`) y propiedad del recurso.

### Base de Datos e Integridad

**P5. ¿Cómo evitan que dos conductores acepten el mismo viaje al mismo tiempo?**
> *Respuesta:* Dentro de `tripService.acceptTrip()` en `api-node`, iniciamos una transacción PostgreSQL y bloqueamos la fila del viaje con **`SELECT * FROM trips WHERE id = $1 FOR UPDATE`**. El primer conductor que llega cambia el estado de `requested` a `accepted`; el segundo queda en espera y, al liberarse el lock, falla la validación de transición (`409 Conflict`).

**P6. ¿Cómo aseguran que nadie escriba datos inconsistentes desde otro microservicio?**
> *Respuesta:* Mediante el patrón **Single Writer** por dominio: solo `api-laravel` administra cuentas en `users`, solo `api-node` modifica el ciclo de vida en `trips`, `driver_profiles`, `vehicles` y `ratings`, y solo `api-python` inserta en `telemetry_points` y `trip_events`. Además, PostgreSQL refuerza las reglas a nivel físico con `CHECK` constraints y llaves foráneas.

**P7. ¿Cómo manejan el recálculo de distancia y tarifa al terminar un viaje?**
> *Respuesta:* Al completar la carrera (`POST /api/trips/:id/complete`), Node invoca a Python (`/internal/telemetry/finalize`), que suma la distancia real Haversine entre los puntos registrados en `telemetry_points` (o usa la distancia estimada si hubo pocos puntos en pruebas) y calcula el monto final en USD y Bs según la configuración de tarifas vigente y la tasa BCV del viaje.

### Seguridad y Marco Legal

**P8. ¿Cómo protegen el sistema contra ataques de fuerza bruta en el login o recuperación de clave?**
> *Respuesta:* En `api-laravel`, `/api/auth/login` cuenta con rate limiting en Redis por correo (máximo 8 intentos fallidos antes de bloqueo temporal `429`), además de middleware `throttle` por IP en rutas públicas. En recuperación de clave, el código OTP de 6 dígitos expira a los 10 minutos, se invalida tras 5 intentos fallidos y el cambio final requiere un `reset_token` de 48 caracteres comparado en tiempo constante (`hash_equals`).

**P9. ¿Por qué el navegador nunca envía el JWT directamente a los microservicios REST?**
> *Respuesta:* `web-laravel` actúa como *Backend-for-Frontend (BFF)*: guarda el JWT dentro de la sesión cifrada del servidor. Para WebSockets en el navegador, solicita a `api-laravel` un `socket_token` efímero de 5 minutos con alcance limitado, minimizando la superficie ante ataques XSS.

**P10. ¿Qué validez legal tiene el sistema respecto a pagos directos y conductores en Venezuela?**
> *Respuesta:* Nuestras vistas legales (`/legal/terminos`, `/legal/privacidad`, `/legal/aviso-legal`) están redactadas bajo la legislación venezolana: definen a TripeaGo como intermediario tecnológico sin relación laboral con conductores, exigen declaración jurada de licencia/certificado médico/póliza RCV al chofer, tratan los pagos como acuerdos directos P2P sin captación bancaria de fondos, y cumplen el Art. 60 de la CRBV y la Ley sobre Mensajes de Datos y Firmas Electrónicas.

**P11. ¿Cómo previenen ataques XSS al permitir que pasajeros y choferes suban fotos/avatares?**
> *Respuesta:* Tanto el backend Auth (`api-laravel`) como `api-node` validan formato estricto Base64 (`jpeg|jpg|png|webp|svg+xml`), límite máximo de peso (`<= 220 KB` codificado / ~150 KB) y, si es SVG, decodifican el contenido para rechazar cualquier etiqueta `<script>`, atributo `on*=` o esquema `javascript:`.

### Tiempo Real, Mapas y Funcionalidad

**P12. ¿Por qué el movimiento del vehículo en el mapa no es lineal sino realista por las calles?**
> *Respuesta:* Implementamos `tripeagoRouteUtils` en el frontend junto con OSRM en Python: obtenemos la polilínea detallada de las vías reales (`overview=full&geometries=geojson`), remuestreamos los vértices conservando esquinas/curvas y proyectamos cada punto GPS recibido (`projectOntoPolyline`) animando suavemente el marcador sobre los segmentos de calle entre actualizaciones.

**P13. ¿Qué sucede si el pasajero decide cancelar o cambiar el destino cuando la carrera ya arrancó?**
> *Respuesta:* El sistema permite ambas operaciones en cualquier estado activo (`requested`, `accepted`, `in_progress`). Al cambiar de ruta (`PATCH /api/trips/:id/route`), `api-node` recotiza distancia y tarifa USD/Bs en Python, actualiza la base de datos y emite `trip:status` por Socket.IO para que el chofer y el administrador vean el nuevo destino en vivo. Si cancela (`POST /api/trips/:id/cancel` o desde *Alerta en Ruta*), la carrera pasa a `cancelled` y notifica a soporte/Central Admin.

**P14. ¿Qué ocurre si el usuario escribe un lugar que OpenStreetMap/Nominatim no responde rápido?**
> *Respuesta:* El buscador combina dos capas: un catálogo local instantáneo (`QUICK_PLACES`) con los principales puntos de Puerto Ordaz y San Félix (Orinokia Mall, Alta Vista, Paseo Caroní, Unare, Aeropuerto, Castillito, UCAB, UNEG, San Félix) junto con consultas cacheadas al endpoint Python `/fares/autocomplete` hacia Nominatim limitado a Venezuela (`countrycodes=ve`).

**P15. ¿Cómo monitorea el Administrador la flota si aún no hay carreras activas?**
> *Respuesta:* El panel Central Admin (`/admin`) muestra tanto los viajes en curso (`activeTrips`) como a todos los conductores en línea (`Panas en la calle`), escuchando el evento WSS `driver:location` y posicionando en el mapa la ubicación real GPS o la zona base operativa de cada unidad.

### Negocio, Costos y Roadmap

**P16. ¿Cómo es monetizable TripeaGo si los pagos de viajes son P2P directos?**
> *Respuesta:* Al no procesar ni retener dinero de terceros, el negocio evita regulaciones bancarias complejas y puede operar con modelos claros: suscripción semanal/mensual fija por conductor habilitado, paquetes de créditos por carreritas aceptadas o planes corporativos para empresas de Ciudad Guayana.

**P17. ¿Cuál es el costo de infraestructura para ponerlo en producción?**
> *Respuesta:* Muy bajo gracias al uso de tecnologías Open Source y mapas sin licencia por clic (OSM/OSRM). Un único VPS con Ubuntu 24.04 (2–4 vCPU, 4 GB RAM, ~$12–$24 USD/mes) o servicios PaaS por contenedores puede alojar los 6 servicios cómodamente para la etapa inicial y de crecimiento en Ciudad Guayana.

**P18. ¿Qué evoluciones futuras soporta esta base técnica sin reescribir el proyecto?**
> *Respuesta:* Gracias a la modularidad actual, se puede incorporar sin reestructurar: (1) app móvil nativa/Flutter consumiendo exactamente las mismas APIs REST (`:8100`, `:3001`, `:8001`) y Socket.IO, (2) envío real de correos SMTP/WhatsApp para los códigos OTP ya implementados, (3) botones de pánico SOS integrados a cuerpos locales y (4) comprobantes de pago móviles en historial de viaje.

---

## 5. Guión de Demostración en Vivo (10–12 minutos)

**Preparación previa (2 min antes):**
1. Ejecutar `.\up.ps1` y verificar que `http://localhost:8000/demo` muestre los servicios en **ONLINE**.
2. Abrir **Ventana 1 (Normal)** en `http://localhost:8000/demo` (para **Pasajero**).
3. Abrir **Ventana 2 (Incógnito)** en `http://localhost:8000/demo` (para **Chofer** y luego **Admin**).

**Secuencia sugerida:**
1. **Login y Recuperación de Clave (`0`, `0c`–`0e`, `11a`–`11c`) — 1.5 min:**
   * Mostrar la pantalla `/login` (estética caribeña, acceso a términos legales y link `¿Olvidaste tu clave?`).
   * Entrar al Centro Demo (`/demo`) y explicar que permite probar roles en 1 clic.
2. **Solicitar Carrerita como Pasajero (`1`, `2`) — 2 min:**
   * Ingresar como `pasajero@tripeago.ve`. Mostrar el mapa en **Alta Vista, Puerto Ordaz** con capa Satélite Híbrido / OpenStreetMap.
   * Escribir un destino (ej. *Unare II* o *Aeropuerto*), mostrar el autocompletado, localidad GPS y cotización automática USD + Bs (tasa BCV) con *Moto Al Tiro* y *TripeaGo Auto*. Pulsar **Pedir carrerita**.
3. **Panel del Chofer y Simulación por Calles (`9`, `5`, `6`) — 2.5 min:**
   * En Ventana Incógnito, entrar como **Chofer Carro** (`conductor@tripeago.ve`), activar **"En el ruedo"** y aceptar la solicitud.
   * Mostrar en ambas ventanas cómo el estado cambia en vivo sin recargar (`¡Ya va en camino!`), iniciar viaje y activar emisión/simulación GPS viendo el marcador avanzar sobre las calles reales en la ventana del pasajero.
4. **Cambio de Ruta y Alerta en Ruta (`6b`) — 2 min:**
   * Desde la vista del pasajero, abrir **Cambiar destino / ruta** (o ir a **Alerta**) y cambiar el destino hacia *San Félix* o *Castillito*, mostrando el recálculo inmediato de distancia/tarifa y la actualización automática.
   * Mostrar la opción de **Cancelación** o completar el viaje desde el panel del chofer y calificar con estrellas (`7`).
5. **Central Admin, Flota en Vivo y Tarifas (`10`, `10c`, `10g`) — 2 min:**
   * En Incógnito, entrar como **Admin** (`admin@tripeago.ve`): enseñar el mapa en vivo con unidades y alertas en tiempo real, el módulo de **Conductores** (aprobación / registro) y la nueva vista **Tarifas** (`/admin/tarifas`) con parámetros por km/metro, recargos nocturnos y simulador en vivo.

---

## 6. Elevator Pitch de Cierre (30 segundos)

> *"TripeaGo es la respuesta tecnológica hecha a la medida de nuestra ciudad: combina la potencia de una arquitectura de microservicios moderna en Laravel, Node.js en tiempo real y Python geoespacial, sobre mapas libres de OpenStreetMap y precios transparentes en dólares y bolívares a tasa BCV. Resuelve la movilidad real sin costos prohibitivos de licencias, con respaldo legal venezolano y lista para operar desde el primer día. ¡Resuelve en un toque!"*
