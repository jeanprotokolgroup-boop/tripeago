"""FareService — Cotización de viajes (CU-04): Venezuela 422, Haversine, OSRM, BCV y caché Redis."""
import asyncio
from copy import deepcopy
import re
from typing import Any
from fastapi import HTTPException

from app.config import settings
from app.schemas import FareQuoteRequest
from app.services.cache_service import cache_service
from app.services.external_clients import external_clients
from app.utils.geo import assert_venezuela

DEFAULT_TARIFFS: dict[str, dict[str, Any]] = {
    "moto": {
        "code": "moto",
        "name": "Moto Al Tiro",
        "subtitle": "1 puesto • Llega en 2 min",
        "desc": "Moto ágil para traslados rápidos en ciudad.",
        "minima": 1.20,
        "base_m": 1000,
        "km": 0.55,
        "metro": 0.00055,
        "recargo_8pm": 15,
        "recargo_11pm": 25,
        "recargo_feriado": 20,
        "trip_category": True,
    },
    "standard": {
        "code": "standard",
        "name": "TripeaGo Auto",
        "subtitle": "4 puestos • Económico",
        "desc": "Vehículo compacto con aire acondicionado para uso diario.",
        "minima": 2.00,
        "base_m": 1000,
        "km": 0.85,
        "metro": 0.00085,
        "recargo_8pm": 15,
        "recargo_11pm": 25,
        "recargo_feriado": 20,
        "trip_category": True,
    },
    "comfort": {
        "code": "comfort",
        "name": "Full Equipo",
        "subtitle": "Aire frío • Sedán confort",
        "desc": "Vehículo amplio y confortable para viajes ejecutivos o con equipaje.",
        "minima": 3.00,
        "base_m": 1200,
        "km": 1.15,
        "metro": 0.00115,
        "recargo_8pm": 15,
        "recargo_11pm": 25,
        "recargo_feriado": 20,
        "trip_category": True,
    },
    "xl": {
        "code": "xl",
        "name": "TripeaGo Camionetón",
        "subtitle": "6 puestos • Pa' todo el combo",
        "desc": "Camioneta espaciosa con aire acondicionado para hasta 6 pasajeros y equipaje.",
        "minima": 3.50,
        "base_m": 1200,
        "km": 1.35,
        "metro": 0.00135,
        "recargo_8pm": 15,
        "recargo_11pm": 25,
        "recargo_feriado": 20,
        "trip_category": True,
    },
}


class FareService:
    def __init__(self) -> None:
        self._memory_tariffs: dict[str, dict[str, Any]] = deepcopy(DEFAULT_TARIFFS)

    def get_tariff_config(self) -> dict[str, dict[str, Any]]:
        cached = cache_service.get_tariff_config()
        if isinstance(cached, dict) and cached:
            self._memory_tariffs = cached
            return cached
        return deepcopy(self._memory_tariffs)

    def save_tariff_category(self, code: str, payload: dict[str, Any]) -> tuple[dict[str, Any], dict[str, dict[str, Any]]]:
        clean_code = re.sub(r"[^a-z0-9_]+", "_", code.strip().lower()).strip("_")
        if not clean_code:
            clean_code = "nave_custom"
        config = self.get_tariff_config()
        existing = config.get(clean_code, {})
        km_val = round(float(payload.get("km", existing.get("km", 1.00))), 2)
        metro_val = round(float(payload.get("metro", km_val / 1000.0)), 5)
        item = {
            "code": clean_code,
            "name": str(payload.get("name") or existing.get("name") or clean_code).strip(),
            "subtitle": str(payload.get("desc") or existing.get("subtitle") or "Categoría personalizada").strip()[:70],
            "desc": str(payload.get("desc") or existing.get("desc") or "").strip(),
            "minima": round(float(payload.get("minima", existing.get("minima", 2.50))), 2),
            "base_m": int(payload.get("base_m", existing.get("base_m", 1000))),
            "km": km_val,
            "metro": metro_val,
            "recargo_8pm": float(payload.get("recargo_8pm", existing.get("recargo_8pm", 15))),
            "recargo_11pm": float(payload.get("recargo_11pm", existing.get("recargo_11pm", 25))),
            "recargo_feriado": float(payload.get("recargo_feriado", existing.get("recargo_feriado", 20))),
            "trip_category": clean_code in ("moto", "standard", "comfort", "xl"),
        }
        config[clean_code] = item
        self._memory_tariffs = config
        cache_service.set_tariff_config(config)
        return item, config

    def calculate_usd(self, distance_km: float, vehicle_category: str = "standard") -> float:
        config = self.get_tariff_config()
        meta = config.get(vehicle_category) or config.get("standard") or DEFAULT_TARIFFS["standard"]
        minima = float(meta.get("minima", settings.fare_min_usd))
        base_m = float(meta.get("base_m", 1000))
        metro = float(meta.get("metro", float(meta.get("km", settings.fare_per_km_usd)) / 1000.0))
        extra_m = max(0.0, (float(distance_km) * 1000.0) - base_m)
        raw = minima + (extra_m * metro)
        return round(max(minima, raw), 2)

    async def get_bcv_rate(self) -> tuple[dict[str, Any], bool]:
        cached = cache_service.get_rate()
        if cached:
            return cached, True
        fresh = await external_clients.get_bcv_rate()
        cache_service.set_rate(fresh)
        return fresh, False

    async def geocode_address(self, query: str) -> dict[str, Any]:
        cached = cache_service.get_geocode(query)
        if cached:
            return {**cached, "cached": True}

        fresh = await external_clients.geocode(query)
        if not fresh:
            raise HTTPException(
                status_code=422,
                detail=f"No se pudo geocodificar la dirección '{query}' dentro de Venezuela.",
            )
        assert_venezuela(fresh["lat"], fresh["lng"], f"dirección '{query}'")
        cache_service.set_geocode(query, fresh)
        return {**fresh, "cached": False}

    async def search_places(self, query: str, limit: int = 6) -> dict[str, Any]:
        clean = query.strip()
        if len(clean) < 2:
            return {"query": clean, "results": [], "cached": False}
        cached = cache_service.get_places_search(clean)
        if cached is not None:
            return {"query": clean, "results": cached[:limit], "cached": True}
        results = await external_clients.search_places(clean, limit=limit)
        if results:
            cache_service.set_places_search(clean, results)
        return {"query": clean, "results": results, "cached": False}

    async def reverse_geocode(self, lat: float, lng: float) -> dict[str, Any]:
        assert_venezuela(lat, lng, "coordenadas GPS")
        cached = cache_service.get_reverse_geocode(lat, lng)
        if cached:
            return {**cached, "cached": True}
        fresh = await external_clients.reverse_geocode(lat, lng)
        cache_service.set_reverse_geocode(lat, lng, fresh)
        return {**fresh, "cached": False}

    async def get_route_data(
        self,
        origin_lat: float,
        origin_lng: float,
        dest_lat: float,
        dest_lng: float,
    ) -> tuple[dict[str, Any], bool]:
        assert_venezuela(origin_lat, origin_lng, "coordenadas de origen")
        assert_venezuela(dest_lat, dest_lng, "coordenadas de destino")

        cached_route = cache_service.get_route(origin_lat, origin_lng, dest_lat, dest_lng)
        if cached_route and len(cached_route.get("polyline") or []) >= 2:
            if cached_route.get("source") != "haversine_fallback":
                return cached_route, True

        fresh_route = await external_clients.get_route(origin_lat, origin_lng, dest_lat, dest_lng)
        cache_service.set_route(origin_lat, origin_lng, dest_lat, dest_lng, fresh_route)
        return fresh_route, False

    async def quote(self, payload: FareQuoteRequest) -> dict[str, Any]:
        cache_hits = {"bcv_rate": False, "origin_geocode": False, "destination_geocode": False, "route": False}

        o_lat, o_lng = payload.origin_lat, payload.origin_lng
        d_lat, d_lng = payload.destination_lat, payload.destination_lng
        origin_addr = payload.origin_address
        dest_addr = payload.destination_address

        # Geocodificación si faltan coordenadas
        if (o_lat is None or o_lng is None) and origin_addr:
            geo_o = await self.geocode_address(origin_addr)
            o_lat, o_lng = geo_o["lat"], geo_o["lng"]
            origin_addr = geo_o["display_name"]
            cache_hits["origin_geocode"] = geo_o["cached"]

        if (d_lat is None or d_lng is None) and dest_addr:
            geo_d = await self.geocode_address(dest_addr)
            d_lat, d_lng = geo_d["lat"], geo_d["lng"]
            dest_addr = geo_d["display_name"]
            cache_hits["destination_geocode"] = geo_d["cached"]

        if o_lat is None or o_lng is None or d_lat is None or d_lng is None:
            raise HTTPException(
                status_code=422,
                detail="Debe suministrar coordenadas (lat/lng) o direcciones válidas de origen y destino.",
            )

        assert_venezuela(o_lat, o_lng, "coordenadas de origen")
        assert_venezuela(d_lat, d_lng, "coordenadas de destino")

        (route_data, route_cached), (bcv_data, bcv_cached) = await asyncio.gather(
            self.get_route_data(o_lat, o_lng, d_lat, d_lng),
            self.get_bcv_rate(),
        )
        cache_hits["route"] = route_cached
        cache_hits["bcv_rate"] = bcv_cached
        bcv_rate = float(bcv_data["rate"])

        distance_km = float(route_data["distance_km"])
        duration_min = int(route_data["duration_min"])

        config = self.get_tariff_config()
        trip_codes = ("moto", "standard", "comfort", "xl")
        categories = []
        for code in trip_codes:
            meta = config.get(code) or DEFAULT_TARIFFS[code]
            usd = self.calculate_usd(distance_km, code)
            ves = round(usd * bcv_rate, 2)
            categories.append(
                {
                    "code": code,
                    "label": meta["name"],
                    "subtitle": meta.get("subtitle") or meta.get("desc") or "",
                    "estimated_fare_usd": usd,
                    "estimated_fare_ves": ves,
                }
            )

        selected_usd = self.calculate_usd(distance_km, payload.vehicle_category)
        selected_ves = round(selected_usd * bcv_rate, 2)

        return {
            "origin": {"lat": o_lat, "lng": o_lng, "address": origin_addr or f"{o_lat:.5f}, {o_lng:.5f}"},
            "destination": {"lat": d_lat, "lng": d_lng, "address": dest_addr or f"{d_lat:.5f}, {d_lng:.5f}"},
            "vehicle_category": payload.vehicle_category,
            "distance_km": distance_km,
            "haversine_km": route_data.get("haversine_km", distance_km),
            "duration_min": duration_min,
            "estimated_fare_usd": selected_usd,
            "estimated_fare_ves": selected_ves,
            "exchange_rate_bcv": bcv_rate,
            "bcv_source": bcv_data.get("source"),
            "route_source": route_data.get("source"),
            "polyline": route_data.get("polyline", []),
            "categories": categories,
            "cache_hits": cache_hits,
            "redis_available": cache_service.is_healthy(),
        }


fare_service = FareService()
