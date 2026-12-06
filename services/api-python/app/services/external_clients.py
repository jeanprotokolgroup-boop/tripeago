"""
ExternalClients — Consumo exclusivo desde Python de APIs externas:
  - Nominatim (geocodificación en Venezuela)
  - OSRM (rutas reales de conducción)
  - Tasa oficial BCV (con contingencia automática)
"""
from datetime import datetime, timezone
import logging
from typing import Any, Optional
import unicodedata
import httpx

from app.config import settings
from app.utils.geo import haversine_km

logger = logging.getLogger("tripeago.external")

USER_AGENT = "TripeaGo-Venezuela/1.0 (+https://tripeago.ve)"

# Catálogo rápido de calles, avenidas, sectores e hitos en Ciudad Guayana y Venezuela
LOCAL_PLACES_CATALOG: list[dict[str, Any]] = [
    {"label": "C.C. Orinokia Mall, Alta Vista, Puerto Ordaz", "locality": "Alta Vista, Puerto Ordaz", "lat": 8.2974, "lng": -62.7421, "keywords": "orinokia mall alta vista puerto ordaz centro comercial"},
    {"label": "C.C. Alta Vista I y II, Puerto Ordaz", "locality": "Alta Vista, Puerto Ordaz", "lat": 8.2953, "lng": -62.7418, "keywords": "cc alta vista ii puerto ordaz torre"},
    {"label": "Plaza Monumento CVG, Alta Vista, Puerto Ordaz", "locality": "Alta Vista, Puerto Ordaz", "lat": 8.2989, "lng": -62.7405, "keywords": "plaza monumento cvg alta vista puerto ordaz"},
    {"label": "Av. Guayana (tramo Alta Vista), Puerto Ordaz", "locality": "Alta Vista, Puerto Ordaz", "lat": 8.2928, "lng": -62.7462, "keywords": "avenida guayana alta vista puerto ordaz"},
    {"label": "Av. Las Américas, Alta Vista Norte, Puerto Ordaz", "locality": "Alta Vista Norte, Puerto Ordaz", "lat": 8.3016, "lng": -62.7392, "keywords": "avenida las americas alta vista norte puerto ordaz"},
    {"label": "Carrera Nekuima, Alta Vista Sur, Puerto Ordaz", "locality": "Alta Vista Sur, Puerto Ordaz", "lat": 8.2942, "lng": -62.7438, "keywords": "carrera nekuima alta vista sur puerto ordaz"},
    {"label": "Paseo Caroní, Unare II, Puerto Ordaz", "locality": "Unare II, Puerto Ordaz", "lat": 8.2795, "lng": -62.7712, "keywords": "paseo caroni unare ii puerto ordaz"},
    {"label": "Unare I / Redoma de Unare, Puerto Ordaz", "locality": "Unare I, Puerto Ordaz", "lat": 8.2827, "lng": -62.7654, "keywords": "unare i redoma puerto ordaz"},
    {"label": "Aeropuerto Internacional Manuel Carlos Piar, Puerto Ordaz", "locality": "Aeropuerto / Unare, Puerto Ordaz", "lat": 8.2885, "lng": -62.7604, "keywords": "aeropuerto manuel carlos piar pzo puerto ordaz"},
    {"label": "Los Olivos / Av. Atlántico, Puerto Ordaz", "locality": "Los Olivos, Puerto Ordaz", "lat": 8.2852, "lng": -62.7524, "keywords": "los olivos avenida atlantico puerto ordaz"},
    {"label": "Villa Colombia, Puerto Ordaz", "locality": "Villa Colombia, Puerto Ordaz", "lat": 8.2896, "lng": -62.7495, "keywords": "villa colombia puerto ordaz"},
    {"label": "Villa Alianza, Puerto Ordaz", "locality": "Villa Alianza, Puerto Ordaz", "lat": 8.2998, "lng": -62.7315, "keywords": "villa alianza puerto ordaz"},
    {"label": "Chilemex, Puerto Ordaz", "locality": "Chilemex, Puerto Ordaz", "lat": 8.3055, "lng": -62.7250, "keywords": "chilemex puerto ordaz"},
    {"label": "Castillito, Av. Principal, Puerto Ordaz", "locality": "Castillito, Puerto Ordaz", "lat": 8.3135, "lng": -62.7128, "keywords": "castillito puerto ordaz comercial"},
    {"label": "Parque La Llovizna, Ciudad Guayana", "locality": "Parque La Llovizna, Puerto Ordaz", "lat": 8.3089, "lng": -62.6714, "keywords": "parque la llovizna caroni ciudad guayana"},
    {"label": "UNEG / Av. Atlántico, Puerto Ordaz", "locality": "Villa Asia / Atlántico, Puerto Ordaz", "lat": 8.2742, "lng": -62.7429, "keywords": "uneg universidad guayana villa asia atlantico puerto ordaz"},
    {"label": "UCAB Guayana, Av. Norte-Sur 4, Puerto Ordaz", "locality": "Cachamay / UCAB, Puerto Ordaz", "lat": 8.2991, "lng": -62.7197, "keywords": "ucab guayana cachamay puerto ordaz"},
    {"label": "Hospital Uyapar, Puerto Ordaz", "locality": "Villa Brasil, Puerto Ordaz", "lat": 8.2947, "lng": -62.7278, "keywords": "hospital uyapar villa brasil puerto ordaz"},
    {"label": "Clínica Chilemex, Puerto Ordaz", "locality": "Chilemex, Puerto Ordaz", "lat": 8.3041, "lng": -62.7263, "keywords": "clinica chilemex puerto ordaz"},
    {"label": "San Félix Centro / Plaza Bolívar, Ciudad Guayana", "locality": "San Félix, Ciudad Guayana", "lat": 8.3746, "lng": -62.6486, "keywords": "san felix centro ciudad guayana bolivar"},
    {"label": "Plaza Francia de Altamira, Chacao, Caracas", "locality": "Altamira, Chacao, Caracas", "lat": 10.4961, "lng": -66.8489, "keywords": "altamira plaza francia chacao caracas"},
    {"label": "C.C. Sambil Chacao, Caracas", "locality": "Chacao, Caracas", "lat": 10.4894, "lng": -66.8548, "keywords": "sambil chacao caracas"},
    {"label": "Aeropuerto Internacional Simón Bolívar, Maiquetía", "locality": "Maiquetía, La Guaira", "lat": 10.6012, "lng": -66.9912, "keywords": "maiquetia aeropuerto caracas la guaira"},
    {"label": "Valencia Centro, Carabobo", "locality": "Valencia, Carabobo", "lat": 10.1620, "lng": -68.0077, "keywords": "valencia carabobo"},
    {"label": "Maracaibo Centro, Zulia", "locality": "Maracaibo, Zulia", "lat": 10.6545, "lng": -71.6406, "keywords": "maracaibo zulia"},
]


def _normalize_text(text: str) -> str:
    nfkd = unicodedata.normalize("NFKD", (text or "").strip().lower())
    return "".join(ch for ch in nfkd if not unicodedata.combining(ch))


def _format_nominatim_place(item: dict[str, Any]) -> dict[str, Any]:
    addr = item.get("address") or {}
    road = addr.get("road") or addr.get("pedestrian") or addr.get("avenue") or addr.get("highway") or ""
    poi = (
        item.get("name")
        or addr.get("amenity")
        or addr.get("shop")
        or addr.get("mall")
        or addr.get("aeroway")
        or addr.get("building")
        or ""
    )
    sector = (
        addr.get("neighbourhood")
        or addr.get("suburb")
        or addr.get("quarter")
        or addr.get("residential")
        or addr.get("city_district")
        or ""
    )
    city = (
        addr.get("city")
        or addr.get("town")
        or addr.get("village")
        or addr.get("municipality")
        or addr.get("state")
        or "Venezuela"
    )
    locality_parts = [p for p in [sector, city] if p]
    locality = ", ".join(dict.fromkeys(locality_parts)) or "Venezuela"

    primary = poi if (poi and poi != road) else road
    label_parts = [p for p in [primary, road if primary and primary != road else "", sector, city] if p]
    label = ", ".join(dict.fromkeys(label_parts)) or (item.get("display_name") or locality)

    return {
        "label": label[:180],
        "street": (road or primary or sector)[:120],
        "locality": locality[:120],
        "display_name": item.get("display_name") or label,
        "lat": round(float(item["lat"]), 6),
        "lng": round(float(item["lon"]), 6),
        "source": "nominatim",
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

    async def search_places(self, query: str, limit: int = 6) -> list[dict[str, Any]]:
        clean = query.strip()
        if len(clean) < 2:
            return []

        norm_q = _normalize_text(clean)
        tokens = [t for t in norm_q.split() if len(t) >= 2]
        local_matches: list[dict[str, Any]] = []
        for entry in LOCAL_PLACES_CATALOG:
            hay = _normalize_text(f"{entry['label']} {entry['locality']} {entry['keywords']}")
            if norm_q in hay or (tokens and all(tok in hay for tok in tokens)):
                local_matches.append({
                    "label": entry["label"],
                    "locality": entry["locality"],
                    "display_name": entry["label"],
                    "lat": entry["lat"],
                    "lng": entry["lng"],
                    "source": "local_catalog",
                })

        remote_matches: list[dict[str, Any]] = []
        try:
            client = self._get_client()
            resp = await client.get(
                f"{settings.nominatim_url.rstrip('/')}/search",
                params={
                    "q": clean,
                    "format": "jsonv2",
                    "addressdetails": 1,
                    "countrycodes": "ve",
                    "accept-language": "es",
                    "limit": max(3, min(limit, 8)),
                    "viewbox": "-63.0,8.5,-62.4,8.1",
                },
                timeout=httpx.Timeout(max(3.5, float(settings.http_client_timeout_seconds))),
            )
            resp.raise_for_status()
            for item in resp.json() or []:
                if "lat" in item and "lon" in item:
                    remote_matches.append(_format_nominatim_place(item))
        except Exception as exc:
            logger.warning("Autocompletado Nominatim no disponible (%s); usando catálogo local.", exc)

        combined: list[dict[str, Any]] = []
        for candidate in [*local_matches, *remote_matches]:
            too_close = any(
                haversine_km(candidate["lat"], candidate["lng"], existing["lat"], existing["lng"]) < 0.09
                for existing in combined
            )
            if not too_close:
                combined.append(candidate)
            if len(combined) >= limit:
                break
        return combined

    async def reverse_geocode(self, lat: float, lng: float) -> dict[str, Any]:
        try:
            client = self._get_client()
            resp = await client.get(
                f"{settings.nominatim_url.rstrip('/')}/reverse",
                params={
                    "lat": lat,
                    "lon": lng,
                    "format": "jsonv2",
                    "addressdetails": 1,
                    "accept-language": "es",
                    "zoom": 18,
                },
                timeout=httpx.Timeout(max(3.5, float(settings.http_client_timeout_seconds))),
            )
            resp.raise_for_status()
            data = resp.json() or {}
            if data and not data.get("error"):
                formatted = _format_nominatim_place({**data, "lat": lat, "lon": lng})
                formatted["source"] = "nominatim_reverse"
                return formatted
        except Exception as exc:
            logger.warning("Reverse geocoding Nominatim no disponible (%s); usando referencia cercana.", exc)

        nearest = min(
            LOCAL_PLACES_CATALOG,
            key=lambda p: haversine_km(lat, lng, p["lat"], p["lng"]),
        )
        dist_km = haversine_km(lat, lng, nearest["lat"], nearest["lng"])
        if dist_km <= 3.0:
            label = f"Cerca de {nearest['label']}"
            locality = nearest["locality"]
        else:
            label = f"Zona cercana a {nearest['locality']} ({lat:.4f}, {lng:.4f})"
            locality = nearest["locality"]

        return {
            "label": label,
            "street": nearest["locality"],
            "locality": locality,
            "display_name": label,
            "lat": round(lat, 6),
            "lng": round(lng, 6),
            "source": "fallback_nearest_locality",
        }

    async def geocode(self, address: str) -> Optional[dict[str, Any]]:
        query = address.strip()
        if not query:
            return None

        matches = await self.search_places(query, limit=1)
        if matches:
            top = matches[0]
            return {
                "query": query,
                "lat": float(top["lat"]),
                "lng": float(top["lng"]),
                "display_name": top.get("label") or top.get("display_name") or query,
                "locality": top.get("locality", ""),
                "source": top.get("source", "nominatim"),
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
