import { env } from '../config/env.js';
import { redisStore } from '../store/redisStore.js';
import { haversineKm } from '../utils/geo.js';

const REQUEST_TIMEOUT_MS = Number(process.env.PYTHON_HTTP_TIMEOUT_MS || 2000);

async function fetchJson(url, options = {}) {
  const controller = new AbortController();
  const timeout = setTimeout(() => controller.abort(), options.timeoutMs || REQUEST_TIMEOUT_MS);
  try {
    const res = await fetch(url, {
      ...options,
      signal: controller.signal,
      headers: {
        'Content-Type': 'application/json',
        'X-Internal-Key': env.internalServiceKey,
        ...(options.headers || {}),
      },
    });
    const text = await res.text();
    let data = null;
    try {
      data = text ? JSON.parse(text) : null;
    } catch {
      data = { raw: text };
    }
    if (!res.ok) {
      const err = new Error(data?.detail || data?.error || `Error HTTP ${res.status} en Python API`);
      err.status = res.status;
      throw err;
    }
    return data;
  } finally {
    clearTimeout(timeout);
  }
}

export const pythonClient = {
  /**
   * Solicita cotización oficial a Python (usualmente resuelta desde caché Redis).
   * Si Python no responde, aplica cálculo de contingencia Haversine para no detener CU-03.
   */
  async quoteFare(tenantId, payload, bearerToken) {
    try {
      return await fetchJson(`${env.pythonApiUrl}/fares/quote`, {
        method: 'POST',
        headers: {
          ...(bearerToken ? { Authorization: `Bearer ${bearerToken}` } : {}),
          'X-Tenant-Id': tenantId,
        },
        body: JSON.stringify(payload),
      });
    } catch (err) {
      if (err.status === 422) {
        throw err;
      }
      console.warn('[PythonClient] Fallback local de cotización (Python no disponible):', err.message);
      const km = Math.max(
        0.5,
        haversineKm(payload.origin_lat, payload.origin_lng, payload.destination_lat, payload.destination_lng) * 1.25
      );
      const mult = { moto: 0.75, standard: 1.0, comfort: 1.35, xl: 1.75 }[payload.vehicle_category || 'standard'] || 1.0;
      const fareUsd = Number(Math.max(2.5, (2.0 + km * 0.65) * mult).toFixed(2));
      const bcv = 47.0;
      return {
        distance_km: Number(km.toFixed(3)),
        duration_min: Math.max(3, Math.round((km / 24) * 60)),
        estimated_fare_usd: fareUsd,
        estimated_fare_ves: Number((fareUsd * bcv).toFixed(2)),
        exchange_rate_bcv: bcv,
        source: 'node_fallback',
      };
    }
  },

  /**
   * Envía un punto GPS a Python para persistencia y detección de eventos.
   * Si Python falla, encola el punto en Redis (`tenant:{tenantId}:telemetry:retry_queue`)
   * sin interrumpir el seguimiento en vivo por WSS.
   */
  async ingestTelemetryPoint(tenantId, pointPayload) {
    try {
      return await fetchJson(`${env.pythonApiUrl}/telemetry/points`, {
        method: 'POST',
        headers: {
          'X-Tenant-Id': tenantId,
          ...(env.selfPublicUrl ? { 'X-Callback-Base-Url': env.selfPublicUrl } : {}),
        },
        body: JSON.stringify({ ...pointPayload, tenant_id: tenantId }),
      });
    } catch (err) {
      if (err.status === 422) {
        console.warn('[PythonClient] Punto GPS rechazado (422):', err.message);
        return null;
      }
      console.warn('[PythonClient] Python no responde; encolando punto GPS en Redis:', err.message);
      await redisStore.enqueueTelemetryRetry(tenantId, pointPayload);
      return { queued: true };
    }
  },

  /**
   * Al completar un viaje (CU-12), llama a Python para calcular distancia real
   * recorrida (de telemetry_points) y tarifa final (USD + Bs).
   */
  async finalizeTripTelemetry(tenantId, tripPayload) {
    try {
      return await fetchJson(`${env.pythonApiUrl}/internal/telemetry/finalize`, {
        method: 'POST',
        headers: { 'X-Tenant-Id': tenantId },
        body: JSON.stringify({ ...tripPayload, tenant_id: tenantId }),
      });
    } catch (err) {
      console.warn('[PythonClient] Fallback al finalizar viaje (Python no disponible):', err.message);
      const km = Number(tripPayload.estimated_distance_km || 1.0);
      const usd = Number(tripPayload.estimated_fare_usd || 2.5);
      const bcv = Number(tripPayload.exchange_rate_bcv || 47.0);
      return {
        actual_distance_km: km,
        final_fare_usd: usd,
        final_fare_ves: Number((usd * bcv).toFixed(2)),
        exchange_rate_bcv: bcv,
        points_count: 0,
        source: 'node_fallback',
      };
    }
  },

  /**
   * Worker periódico que drena la cola de reintentos en Redis cuando Python vuelve en línea.
   */
  startRetryWorker(intervalMs = 10000) {
    return setInterval(async () => {
      if (!redisStore.isHealthy()) return;
      const tenantIds = await redisStore.listRetryQueueTenants();
      for (const tenantId of tenantIds) {
        const batch = await redisStore.popTelemetryRetryBatch(tenantId, 20);
        if (batch.length === 0) continue;
        for (const item of batch) {
          try {
            await fetchJson(`${env.pythonApiUrl}/telemetry/points`, {
              method: 'POST',
              headers: { 'X-Tenant-Id': tenantId },
              body: JSON.stringify({ ...item.payload, tenant_id: tenantId }),
            });
          } catch (err) {
            if (err.status !== 422) {
              await redisStore.enqueueTelemetryRetry(tenantId, item.payload);
              break; // Python sigue caído, reintentar en el próximo ciclo
            }
          }
        }
      }
    }, intervalMs);
  },
};
