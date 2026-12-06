"""
ExternalClients — Consumo exclusivo desde Python de APIs externas:
  - Nominatim (geocodificación en Venezuela)
  - OSRM (rutas reales de conducción)
  - Tasa oficial BCV (con contingencia automática)
"""
from datetime import datetime, timezone
import logging
from typing import Any, Optional
import httpx

from app.config import settings
from app.utils.geo import haversine_km

logger = logging.getLogger("tripeago.external")

USER_AGENT = "TripeaGo-Venezuela/1.0 (+https://tripeago.ve)"

# Referencias conocidas en Venezuela como contingencia si Nominatim está sin salida a Internet
VENEZUELA_KNOWN_PLACES: dict[str, tuple[float, float, str]] = {
    "altamira": (10.4961, -66.8489, "Plaza Francia de Altamira, Chacao, Caracas"),
    "sambil chacao": (10.4894, -66.8548, "C.C. Sambil Chacao, Caracas"),
    "las mercedes": (10.4810, -66.8594, "Las Mercedes, Baruta, Caracas"),
    "campo alegre": (10.4926, -66.8608, "Campo Alegre, Chacao, Caracas"),
    "plaza venezuela": (10.4960, -66.8832, "Plaza Venezuela, Libertador, Caracas"),
    "maiquetia": (10.6012, -66.9912, "Aeropuerto Internacional Simón Bolívar, Maiquetía"),
    "puerto ordaz": (8.2966, -62.7427, "Alta Vista, Puerto Ordaz, Ciudad Guayana"),
    "alta vista": (8.2974, -62.7421, "C.C. Orinokia Mall, Alta Vista, Ciudad Guayana"),
    "orinokia": (8.2974, -62.7421, "Orinokia Mall, Puerto Ordaz, Ciudad Guayana"),
    "san felix": (8.3746, -62.6486, "San Félix, Ciudad Guayana, Bolívar"),
    "valencia": (10.1620, -68.0077, "Valencia, Carabobo, Venezuela"),
    "maracaibo": (10.6545, -71.6406, "Maracaibo, Zulia, Venezuela"),
}


class ExternalClients:
    def __init__(self) -> None:
        self.timeout = httpx.Timeout(settings.http_client_timeout_seconds)
        self._client: Optional[httpx.AsyncClient] = None

    def _get_client(self) -> httpx.AsyncClient:
        if self._client is None or self._client.is_closed:
            self._client = httpx.AsyncClient(
                timeout=self.timeout,
                headers={"User-Agent": USER_AGENT},
                limits=httpx.Limits(max_connections=20, max_keepalive_connections=10),
            )
        return self._client

    async def close(self) -> None:
        if self._client is not None and not self._client.is_closed:
            await self._client.aclose()
            self._client = None

    async def geocode(self, address: str) -> Optional[dict[str, Any]]:
        query = address.strip()
        if not query:
            return None

        try:
            client = self._get_client()
            resp = await client.get(
                f"{settings.nominatim_url.rstrip('/')}/search",
                params={
                    "q": f"{query}, Venezuela",
                    "format": "json",
                    "limit": 1,
                    "countrycodes": "ve",
                },
            )
            resp.raise_for_status()
            items = resp.json()
            if items:
                top = items[0]
                return {
                    "query": query,
                    "lat": float(top["lat"]),
                    "lng": float(top["lon"]),
                    "display_name": top.get("display_name", query),
                    "source": "nominatim",
                }
        except Exception as exc:
            logger.warning("Nominatim no disponible (%s); evaluando contingencia local.", exc)

        lowered = query.lower()
        for key, (lat, lng, label) in VENEZUELA_KNOWN_PLACES.items():
            if key in lowered:
                return {
                    "query": query,
                    "lat": lat,
                    "lng": lng,
                    "display_name": label,
                    "source": "fallback_ve_catalog",
                }
        return None

    async def get_route(
        self, origin_lat: float, origin_lng: float, dest_lat: float, dest_lng: float
    ) -> dict[str, Any]:
        haversine_dist = haversine_km(origin_lat, origin_lng, dest_lat, dest_lng)
        coords_segment = f"{origin_lng},{origin_lat};{dest_lng},{dest_lat}"
        candidate_urls = [
            (f"{settings.osrm_url.rstrip('/')}/route/v1/driving/{coords_segment}", "osrm"),
            (f"https://routing.openstreetmap.de/routed-car/route/v1/driving/{coords_segment}", "osm_routed_car"),
        ]
        route_timeout = httpx.Timeout(max(4.0, float(settings.http_client_timeout_seconds)))

        for url, source_name in candidate_urls:
            try:
                client = self._get_client()
                resp = await client.get(
                    url,
                    params={"overview": "full", "geometries": "geojson", "steps": "false"},
                    timeout=route_timeout,
                )
                resp.raise_for_status()
                payload = resp.json()
                routes = payload.get("routes") or []
                if routes:
                    route = routes[0]
                    dist_km = max(0.3, float(route["distance"]) / 1000.0)
                    dur_min = max(2, int(round(float(route["duration"]) / 60.0)))
                    coords = route.get("geometry", {}).get("coordinates", [])
                    # Convertir [lng, lat] -> [lat, lng] para Leaflet con traza exacta por calles
                    polyline = [[round(float(c[1]), 6), round(float(c[0]), 6)] for c in coords if len(c) >= 2]
                    if len(polyline) >= 2:
                        return {
                            "distance_km": round(dist_km, 3),
                            "haversine_km": round(haversine_dist, 3),
                            "duration_min": dur_min,
                            "polyline": polyline,
                            "source": source_name,
                        }
            except Exception as exc:
                logger.warning("Ruta %s no disponible (%s); probando siguiente.", source_name, exc)

        fallback_km = max(0.5, haversine_dist * 1.25)
        fallback_min = max(3, int(round((fallback_km / 24.0) * 60.0)))
        return {
            "distance_km": round(fallback_km, 3),
            "haversine_km": round(haversine_dist, 3),
            "duration_min": fallback_min,
            "polyline": [[origin_lat, origin_lng], [dest_lat, dest_lng]],
            "source": "haversine_fallback",
        }

    async def get_bcv_rate(self) -> dict[str, Any]:
        now_iso = datetime.now(timezone.utc).isoformat()
        try:
            client = self._get_client()
            resp = await client.get(settings.bcv_rate_url)
            resp.raise_for_status()
            data = resp.json()
            rate_val = (
                data.get("promedio")
                or data.get("price")
                or data.get("valor")
                or data.get("rate")
            )
            if rate_val and float(rate_val) > 0:
                return {
                    "rate": round(float(rate_val), 4),
                    "currency": "VES",
                    "source": "bcv_api",
                    "fetched_at": now_iso,
                }
        except Exception as exc:
            logger.warning("API tasa BCV no disponible (%s); usando tasa de contingencia.", exc)

        return {
            "rate": round(float(settings.bcv_fallback_rate), 4),
            "currency": "VES",
            "source": "bcv_contingency_fallback",
            "fetched_at": now_iso,
        }


external_clients = ExternalClients()
