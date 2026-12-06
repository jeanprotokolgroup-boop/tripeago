"""AnalyticsService — Métricas, ranking de conductores, historial de ruta y reportes (CU-18)."""
from typing import Any

from app.db import tenant_connection
from app.services.fare_service import fare_service


class AnalyticsService:
    async def trip_metrics(self, tenant_id: str) -> dict[str, Any]:
        bcv_data, bcv_cached = await fare_service.get_bcv_rate(tenant_id)

        with tenant_connection(tenant_id) as conn:
            with conn.cursor() as cur:
                cur.execute(
                    """
                    SELECT
                        COUNT(*)::int AS total_trips,
                        COUNT(*) FILTER (WHERE status = 'completed')::int AS completed_trips,
                        COUNT(*) FILTER (WHERE status IN ('requested', 'accepted', 'in_progress'))::int AS active_trips,
                        COUNT(*) FILTER (WHERE status = 'in_progress')::int AS in_progress_trips,
                        COUNT(*) FILTER (WHERE status = 'cancelled')::int AS cancelled_trips,
                        COALESCE(SUM(final_fare_usd) FILTER (WHERE status = 'completed'), 0)::float AS total_revenue_usd,
                        COALESCE(SUM(final_fare_ves) FILTER (WHERE status = 'completed'), 0)::float AS total_revenue_ves,
                        COALESCE(AVG(actual_distance_km) FILTER (WHERE status = 'completed'), 0)::float AS avg_distance_km,
                        COALESCE(AVG(final_fare_usd) FILTER (WHERE status = 'completed'), 0)::float AS avg_fare_usd
                    FROM trips
                    """
                )
                trip_stats = dict(cur.fetchone())

                cur.execute(
                    """
                    SELECT
                        COUNT(*)::int AS total_drivers,
                        COUNT(*) FILTER (WHERE approval_status = 'approved')::int AS approved_drivers,
                        COUNT(*) FILTER (WHERE approval_status = 'pending')::int AS pending_drivers,
                        COUNT(*) FILTER (WHERE is_online = TRUE AND approval_status = 'approved')::int AS online_drivers
                    FROM driver_profiles
                    """
                )
                driver_stats = dict(cur.fetchone())

                cur.execute(
                    """
                    SELECT
                        COUNT(*)::int AS total_alerts,
                        COUNT(*) FILTER (WHERE resolved = FALSE)::int AS unresolved_alerts,
                        COUNT(*) FILTER (WHERE event_type = 'speeding')::int AS speeding_alerts,
                        COUNT(*) FILTER (WHERE event_type = 'signal_loss')::int AS signal_loss_alerts,
                        COUNT(*) FILTER (WHERE event_type = 'route_deviation')::int AS route_deviation_alerts
                    FROM trip_events
                    """
                )
                alert_stats = dict(cur.fetchone())

        return {
            "trips": trip_stats,
            "drivers": driver_stats,
            "alerts": alert_stats,
            "exchange_rate_bcv": {
                "rate": bcv_data["rate"],
                "source": bcv_data["source"],
                "cached": bcv_cached,
            },
        }

    def driver_ranking(self, tenant_id: str, limit: int = 10) -> list[dict[str, Any]]:
        safe_limit = max(1, min(limit, 50))
        with tenant_connection(tenant_id) as conn:
            with conn.cursor() as cur:
                cur.execute(
                    """
                    SELECT
                        u.id AS driver_id,
                        u.full_name,
                        u.email,
                        dp.approval_status,
                        dp.is_online,
                        dp.rating_avg::float AS rating_avg,
                        dp.rating_count::int AS rating_count,
                        v.plate,
                        v.brand,
                        v.model,
                        COUNT(t.id) FILTER (WHERE t.status = 'completed')::int AS completed_trips,
                        COALESCE(SUM(t.final_fare_usd) FILTER (WHERE t.status = 'completed'), 0)::float AS total_earnings_usd,
                        COALESCE(SUM(t.actual_distance_km) FILTER (WHERE t.status = 'completed'), 0)::float AS total_km,
                        (
                            SELECT COUNT(*)::int FROM trip_events te WHERE te.driver_id = u.id
                        ) AS alerts_count
                    FROM driver_profiles dp
                    JOIN users u ON u.id = dp.user_id
                    LEFT JOIN vehicles v ON v.driver_profile_id = dp.id AND v.is_active = TRUE
                    LEFT JOIN trips t ON t.driver_id = u.id
                    GROUP BY u.id, dp.id, v.id
                    ORDER BY completed_trips DESC, dp.rating_avg DESC, total_earnings_usd DESC
                    LIMIT %s
                    """,
                    (safe_limit,),
                )
                return [dict(r) for r in cur.fetchall()]

    def recent_alerts(self, tenant_id: str, limit: int = 50) -> list[dict[str, Any]]:
        safe_limit = max(1, min(limit, 100))
        with tenant_connection(tenant_id) as conn:
            with conn.cursor() as cur:
                cur.execute(
                    """
                    SELECT
                        te.id, te.trip_id, te.driver_id, te.event_type, te.severity,
                        te.message, te.lat, te.lng, te.metadata, te.resolved, te.created_at,
                        u.full_name AS driver_name,
                        t.origin_address, t.destination_address, t.status AS trip_status
                    FROM trip_events te
                    LEFT JOIN users u ON u.id = te.driver_id
                    LEFT JOIN trips t ON t.id = te.trip_id
                    ORDER BY te.created_at DESC
                    LIMIT %s
                    """,
                    (safe_limit,),
                )
                rows = []
                for r in cur.fetchall():
                    item = dict(r)
                    item["id"] = str(item["id"])
                    item["trip_id"] = str(item["trip_id"])
                    item["driver_id"] = str(item["driver_id"]) if item["driver_id"] else None
                    item["created_at"] = item["created_at"].isoformat()
                    rows.append(item)
                return rows

    async def trip_route(self, tenant_id: str, trip_id: str) -> dict[str, Any]:
        trip_coords = None
        with tenant_connection(tenant_id) as conn:
            with conn.cursor() as cur:
                cur.execute(
                    """
                    SELECT origin_lat::float AS origin_lat, origin_lng::float AS origin_lng,
                           destination_lat::float AS destination_lat, destination_lng::float AS destination_lng
                    FROM trips
                    WHERE id = %s
                    """,
                    (trip_id,),
                )
                trip_coords = cur.fetchone()

                cur.execute(
                    """
                    SELECT id, lat, lng, speed_kmh::float AS speed_kmh, heading::float AS heading, recorded_at
                    FROM telemetry_points
                    WHERE trip_id = %s
                    ORDER BY recorded_at ASC
                    """,
                    (trip_id,),
                )
                points = [
                    {
                        "id": r["id"],
                        "lat": float(r["lat"]),
                        "lng": float(r["lng"]),
                        "speed_kmh": float(r["speed_kmh"]),
                        "heading": float(r["heading"]),
                        "recorded_at": r["recorded_at"].isoformat(),
                    }
                    for r in cur.fetchall()
                ]

                cur.execute(
                    """
                    SELECT id, event_type, severity, message, lat, lng, metadata, created_at
                    FROM trip_events
                    WHERE trip_id = %s
                    ORDER BY created_at ASC
                    """,
                    (trip_id,),
                )
                events = [
                    {
                        "id": str(r["id"]),
                        "event_type": r["event_type"],
                        "severity": r["severity"],
                        "message": r["message"],
                        "lat": r["lat"],
                        "lng": r["lng"],
                        "metadata": r["metadata"],
                        "created_at": r["created_at"].isoformat(),
                    }
                    for r in cur.fetchall()
                ]

        planned_polyline: list[list[float]] = []
        route_source = "none"
        if trip_coords:
            try:
                route_data, _ = await fare_service.get_route_data(
                    tenant_id,
                    float(trip_coords["origin_lat"]),
                    float(trip_coords["origin_lng"]),
                    float(trip_coords["destination_lat"]),
                    float(trip_coords["destination_lng"]),
                )
                planned_polyline = route_data.get("polyline") or []
                route_source = str(route_data.get("source") or "osrm")
            except Exception:
                planned_polyline = [
                    [float(trip_coords["origin_lat"]), float(trip_coords["origin_lng"])],
                    [float(trip_coords["destination_lat"]), float(trip_coords["destination_lng"])],
                ]
                route_source = "fallback"

        return {
            "trip_id": trip_id,
            "points_count": len(points),
            "points": points,
            "events": events,
            "planned_polyline": planned_polyline,
            "route_source": route_source,
        }


analytics_service = AnalyticsService()
