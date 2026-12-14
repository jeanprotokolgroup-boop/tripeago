"""
TelemetryService — Ingesta de telemetría GPS (CU-13), detección de anomalías (CU-17)
y cálculo de distancia real y tarifa final al completar viaje (CU-12).
Single Writer exclusivo sobre `telemetry_points` y `trip_events`.
"""
from datetime import datetime, timezone
import json
import logging
from typing import Any
import httpx
from fastapi import HTTPException

from app.config import settings
from app.db import db_connection
from app.schemas import FinalizeTripRequest, TelemetryPointIn
from app.services.cache_service import cache_service
from app.services.fare_service import fare_service
from app.utils.geo import assert_venezuela, haversine_km, point_to_segment_distance_meters

logger = logging.getLogger("tripeago.telemetry")


class TelemetryService:
    def check_speed(self, speed_kmh: float) -> dict[str, Any] | None:
        if speed_kmh > settings.speed_limit_kmh:
            severity = "critical" if speed_kmh >= settings.speed_limit_kmh + 25 else "high"
            return {
                "event_type": "speeding",
                "severity": severity,
                "message": f"Exceso de velocidad detectado: {speed_kmh:.1f} km/h (límite {settings.speed_limit_kmh:.0f} km/h)",
                "metadata": {"speed_kmh": speed_kmh, "limit_kmh": settings.speed_limit_kmh},
            }
        return None

    def check_signal(self, prev_recorded_at: datetime | None, current_recorded_at: datetime) -> dict[str, Any] | None:
        if not prev_recorded_at:
            return None
        delta_sec = (current_recorded_at - prev_recorded_at).total_seconds()
        if delta_sec > settings.signal_loss_seconds:
            return {
                "event_type": "signal_loss",
                "severity": "medium" if delta_sec < 60 else "high",
                "message": f"Pérdida temporal de señal GPS detectada ({int(delta_sec)} s sin reporte)",
                "metadata": {"gap_seconds": round(delta_sec, 1), "threshold_seconds": settings.signal_loss_seconds},
            }
        return None

    def check_route(
        self,
        lat: float,
        lng: float,
        origin_lat: float,
        origin_lng: float,
        dest_lat: float,
        dest_lng: float,
        polyline: list[list[float]] | None = None,
    ) -> dict[str, Any] | None:
        if polyline and len(polyline) >= 2:
            deviation_m = min(
                point_to_segment_distance_meters(
                    lat, lng, float(polyline[i][0]), float(polyline[i][1]),
                    float(polyline[i + 1][0]), float(polyline[i + 1][1]),
                )
                for i in range(len(polyline) - 1)
            )
        else:
            deviation_m = point_to_segment_distance_meters(lat, lng, origin_lat, origin_lng, dest_lat, dest_lng)
        if deviation_m > settings.route_deviation_meters:
            return {
                "event_type": "route_deviation",
                "severity": "high" if deviation_m > settings.route_deviation_meters * 2 else "medium",
                "message": f"Desvío de ruta detectado ({int(deviation_m)} m fuera del corredor esperado)",
                "metadata": {
                    "deviation_meters": round(deviation_m, 1),
                    "threshold_meters": settings.route_deviation_meters,
                },
            }
        return None

    async def _dispatch_alert_to_node(self, alert_row: dict[str, Any], node_callback_url: str | None = None) -> None:
        base_url = (node_callback_url or settings.node_api_url).strip().rstrip("/")
        if not base_url.startswith(("http://", "https://")):
            base_url = settings.node_api_url.rstrip("/")
        url = f"{base_url}/internal/alerts"
        payload = {
            "id": str(alert_row["id"]),
            "trip_id": str(alert_row["trip_id"]),
            "driver_id": str(alert_row["driver_id"]) if alert_row.get("driver_id") else None,
            "event_type": alert_row["event_type"],
            "severity": alert_row["severity"],
            "message": alert_row["message"],
            "lat": alert_row.get("lat"),
            "lng": alert_row.get("lng"),
            "metadata": alert_row.get("metadata") or {},
            "created_at": alert_row["created_at"].isoformat() if isinstance(alert_row["created_at"], datetime) else str(alert_row["created_at"]),
        }
        try:
            async with httpx.AsyncClient(timeout=httpx.Timeout(2.0)) as client:
                await client.post(
                    url,
                    json=payload,
                    headers={"X-Internal-Key": settings.internal_service_key},
                )
        except Exception as exc:
            logger.warning("No se pudo despachar alerta a Node POST /internal/alerts: %s", exc)

    async def ingest_point(
        self,
        point: TelemetryPointIn,
        node_callback_url: str | None = None,
    ) -> dict[str, Any]:
        assert_venezuela(point.lat, point.lng, "punto GPS")

        recorded_at = point.recorded_at or datetime.now(timezone.utc)
        if recorded_at.tzinfo is None:
            recorded_at = recorded_at.replace(tzinfo=timezone.utc)

        created_events: list[dict[str, Any]] = []

        with db_connection() as conn:
            with conn.cursor() as cur:
                # 1. Validar que el viaje existe
                cur.execute(
                    """
                    SELECT id, status, origin_lat, origin_lng, destination_lat, destination_lng
                    FROM trips
                    WHERE id = %s
                    """,
                    (point.trip_id,),
                )
                trip = cur.fetchone()
                if not trip:
                    raise HTTPException(status_code=404, detail="Viaje no encontrado")

                # 2. Consultar último punto registrado para evaluar pérdida de señal
                cur.execute(
                    """
                    SELECT recorded_at FROM telemetry_points
                    WHERE trip_id = %s
                    ORDER BY recorded_at DESC
                    LIMIT 1
                    """,
                    (point.trip_id,),
                )
                prev_row = cur.fetchone()
                prev_recorded = prev_row["recorded_at"] if prev_row else None

                # 3. Insertar punto GPS (Single Writer: Python)
                cur.execute(
                    """
                    INSERT INTO telemetry_points
                        (trip_id, driver_id, lat, lng, speed_kmh, heading, accuracy_m, recorded_at)
                    VALUES (%s, %s, %s, %s, %s, %s, %s, %s)
                    RETURNING id, recorded_at
                    """,
                    (
                        point.trip_id,
                        point.driver_id,
                        point.lat,
                        point.lng,
                        point.speed_kmh,
                        point.heading,
                        point.accuracy_m,
                        recorded_at,
                    ),
                )
                inserted_point = cur.fetchone()

                # 4. Evaluar reglas de alerta
                cached_route = cache_service.get_route(
                    float(trip["origin_lat"]),
                    float(trip["origin_lng"]),
                    float(trip["destination_lat"]),
                    float(trip["destination_lng"]),
                )
                candidate_alerts = [
                    self.check_speed(point.speed_kmh),
                    self.check_signal(prev_recorded, recorded_at),
                    self.check_route(
                        point.lat,
                        point.lng,
                        float(trip["origin_lat"]),
                        float(trip["origin_lng"]),
                        float(trip["destination_lat"]),
                        float(trip["destination_lng"]),
                        polyline=(cached_route or {}).get("polyline"),
                    ),
                ]

                for alert in candidate_alerts:
                    if not alert:
                        continue
                    cur.execute(
                        """
                        INSERT INTO trip_events
                            (trip_id, driver_id, event_type, severity, message, lat, lng, metadata)
                        VALUES (%s, %s, %s, %s, %s, %s, %s, %s::jsonb)
                        RETURNING id, trip_id, driver_id, event_type, severity, message, lat, lng, metadata, created_at
                        """,
                        (
                            point.trip_id,
                            point.driver_id,
                            alert["event_type"],
                            alert["severity"],
                            alert["message"],
                            point.lat,
                            point.lng,
                            json.dumps(alert["metadata"]),
                        ),
                    )
                    created_events.append(dict(cur.fetchone()))

        # 5. Notificar a Node por HTTP (POST /internal/alerts) fuera de la transacción BD
        for ev in created_events:
            await self._dispatch_alert_to_node(ev, node_callback_url=node_callback_url)

        return {
            "point_id": inserted_point["id"],
            "trip_id": point.trip_id,
            "recorded_at": inserted_point["recorded_at"].isoformat(),
            "alerts_triggered": len(created_events),
            "events": [
                {
                    "id": str(ev["id"]),
                    "event_type": ev["event_type"],
                    "severity": ev["severity"],
                    "message": ev["message"],
                }
                for ev in created_events
            ],
        }

    async def finalize_trip(self, req: FinalizeTripRequest) -> dict[str, Any]:
        """CU-12: Calcula distancia real recorrida (desde telemetry_points) y tarifa final USD + Bs."""
        with db_connection() as conn:
            with conn.cursor() as cur:
                cur.execute(
                    """
                    SELECT lat, lng, recorded_at
                    FROM telemetry_points
                    WHERE trip_id = %s
                    ORDER BY recorded_at ASC
                    """,
                    (req.trip_id,),
                )
                points = cur.fetchall()

        points_count = len(points)
        if points_count >= 2:
            total_km = 0.0
            for idx in range(1, points_count):
                p1 = points[idx - 1]
                p2 = points[idx]
                total_km += haversine_km(
                    float(p1["lat"]), float(p1["lng"]), float(p2["lat"]), float(p2["lng"])
                )
            actual_km = round(max(0.3, total_km), 3)
            distance_source = "telemetry_gps"
        else:
            actual_km = round(max(0.3, float(req.estimated_distance_km or 1.0)), 3)
            distance_source = "estimated_fallback"

        if req.exchange_rate_bcv and req.exchange_rate_bcv > 0:
            bcv_rate = float(req.exchange_rate_bcv)
        else:
            bcv_data, _ = await fare_service.get_bcv_rate()
            bcv_rate = float(bcv_data["rate"])

        final_usd = fare_service.calculate_usd(actual_km, req.vehicle_category)
        final_ves = round(final_usd * bcv_rate, 2)

        return {
            "trip_id": req.trip_id,
            "actual_distance_km": actual_km,
            "final_fare_usd": final_usd,
            "final_fare_ves": final_ves,
            "exchange_rate_bcv": bcv_rate,
            "points_count": points_count,
            "distance_source": distance_source,
        }

    async def record_manual_alert(
        self,
        trip_id: str,
        motivo_alerta: str,
        observacion: str = "",
        lat: float | None = None,
        lng: float | None = None,
        reporter_id: str | None = None,
        node_callback_url: str | None = None,
    ) -> dict[str, Any]:
        """Registra una alerta manual en ruta (Figma 6b) en trip_events y notifica a Node WSS."""
        reason_labels = {
            "cambio_ruta": "Cambio de ruta",
            "cancelacion_carrera": "Cancelación de carrera",
            "otros": "Otros",
        }
        event_type_map = {
            "cambio_ruta": "route_deviation",
            "cancelacion_carrera": "geofence_violation",
            "otros": "route_deviation",
        }
        label = reason_labels.get(motivo_alerta, "Alerta en ruta")
        event_type = event_type_map.get(motivo_alerta, "route_deviation")
        clean_obs = (observacion or "").strip()
        msg = f"Alerta en ruta ({label})" + (f": {clean_obs}" if clean_obs else " reportada por el pasajero.")

        with db_connection() as conn:
            with conn.cursor() as cur:
                cur.execute(
                    """
                    SELECT id, driver_id, origin_lat, origin_lng
                    FROM trips
                    WHERE id = %s
                    LIMIT 1
                    """,
                    (trip_id,),
                )
                trip = cur.fetchone()
                if not trip:
                    raise HTTPException(status_code=404, detail="Viaje no encontrado para registrar alerta.")

                use_lat = lat
                use_lng = lng
                if use_lat is None or use_lng is None:
                    cur.execute(
                        """
                        SELECT lat, lng FROM telemetry_points
                        WHERE trip_id = %s
                        ORDER BY recorded_at DESC
                        LIMIT 1
                        """,
                        (trip_id,),
                    )
                    last_pt = cur.fetchone()
                    if last_pt:
                        use_lat = float(last_pt["lat"])
                        use_lng = float(last_pt["lng"])
                    else:
                        use_lat = float(trip["origin_lat"])
                        use_lng = float(trip["origin_lng"])

                metadata = {
                    "source": "passenger_alert",
                    "motivo": motivo_alerta,
                    "motivo_label": label,
                    "observacion": clean_obs,
                    "reported_by": reporter_id,
                }
                cur.execute(
                    """
                    INSERT INTO trip_events
                        (trip_id, driver_id, event_type, severity, message, lat, lng, metadata)
                    VALUES (%s, %s, %s, 'high', %s, %s, %s, %s::jsonb)
                    RETURNING id, trip_id, driver_id, event_type, severity, message, lat, lng, metadata, created_at
                    """,
                    (
                        trip_id,
                        str(trip["driver_id"]) if trip["driver_id"] else None,
                        event_type,
                        msg[:300],
                        use_lat,
                        use_lng,
                        json.dumps(metadata),
                    ),
                )
                row = dict(cur.fetchone())

        await self._dispatch_alert_to_node(row, node_callback_url=node_callback_url)
        return {
            "id": str(row["id"]),
            "trip_id": str(row["trip_id"]),
            "event_type": row["event_type"],
            "severity": row["severity"],
            "message": row["message"],
            "lat": row["lat"],
            "lng": row["lng"],
            "created_at": row["created_at"].isoformat(),
        }


telemetry_service = TelemetryService()
