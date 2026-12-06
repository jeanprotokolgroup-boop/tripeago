"""FareService — Cotización de viajes (CU-04): Venezuela 422, Haversine, OSRM, BCV y caché Redis."""
import asyncio
from typing import Any
from fastapi import HTTPException

from app.config import settings
from app.schemas import FareQuoteRequest
from app.services.cache_service import cache_service
from app.services.external_clients import external_clients
from app.utils.geo import assert_venezuela

CATEGORY_META: dict[str, dict[str, Any]] = {
    "standard": {
        "code": "standard",
        "label": "TripeaGo ahí mismito",
        "subtitle": "4 puestos • Económico",
        "multiplier": 1.0,
    },
    "comfort": {
        "code": "comfort",
        "label": "TripeaGo Full Equipo",
        "subtitle": "Aire frío • Sedán confort",
        "multiplier": 1.35,
    },
    "xl": {
        "code": "xl",
        "label": "TripeaGo Camionetón",
        "subtitle": "6 puestos • Pa' todo el combo",
        "multiplier": 1.75,
    },
    "moto": {
        "code": "moto",
        "label": "TripeaGo Moto Express",
        "subtitle": "1 puesto • Esquiva las colas",
        "multiplier": 0.75,
    },
}


class FareService:
    @staticmethod
    def calculate_usd(distance_km: float, vehicle_category: str = "standard") -> float:
        meta = CATEGORY_META.get(vehicle_category, CATEGORY_META["standard"])
        raw = (settings.fare_base_usd + distance_km * settings.fare_per_km_usd) * meta["multiplier"]
        return round(max(settings.fare_min_usd, raw), 2)

    async def get_bcv_rate(self, tenant_id: str) -> tuple[dict[str, Any], bool]:
        cached = cache_service.get_rate(tenant_id)
        if cached:
            return cached, True
        fresh = await external_clients.get_bcv_rate()
        cache_service.set_rate(tenant_id, fresh)
        return fresh, False

    async def geocode_address(self, tenant_id: str, query: str) -> dict[str, Any]:
        cached = cache_service.get_geocode(tenant_id, query)
        if cached:
            return {**cached, "cached": True}

        fresh = await external_clients.geocode(query)
        if not fresh:
            raise HTTPException(
                status_code=422,
                detail=f"No se pudo geocodificar la dirección '{query}' dentro de Venezuela.",
            )
        assert_venezuela(fresh["lat"], fresh["lng"], f"dirección '{query}'")
        cache_service.set_geocode(tenant_id, query, fresh)
        return {**fresh, "cached": False}

    async def search_places(self, tenant_id: str, query: str, limit: int = 6) -> dict[str, Any]:
        clean = query.strip()
        if len(clean) < 2:
            return {"query": clean, "results": [], "cached": False}
        cached = cache_service.get_places_search(tenant_id, clean)
        if cached is not None:
            return {"query": clean, "results": cached[:limit], "cached": True}
        results = await external_clients.search_places(clean, limit=limit)
        if results:
            cache_service.set_places_search(tenant_id, clean, results)
        return {"query": clean, "results": results, "cached": False}

    async def reverse_geocode(self, tenant_id: str, lat: float, lng: float) -> dict[str, Any]:
        assert_venezuela(lat, lng, "coordenadas GPS")
        cached = cache_service.get_reverse_geocode(tenant_id, lat, lng)
        if cached:
            return {**cached, "cached": True}
        fresh = await external_clients.reverse_geocode(lat, lng)
        cache_service.set_reverse_geocode(tenant_id, lat, lng, fresh)
        return {**fresh, "cached": False}

    async def get_route_data(
        self,
        tenant_id: str,
        origin_lat: float,
        origin_lng: float,
        dest_lat: float,
        dest_lng: float,
    ) -> tuple[dict[str, Any], bool]:
        assert_venezuela(origin_lat, origin_lng, "coordenadas de origen")
        assert_venezuela(dest_lat, dest_lng, "coordenadas de destino")

        cached_route = cache_service.get_route(tenant_id, origin_lat, origin_lng, dest_lat, dest_lng)
        if cached_route and len(cached_route.get("polyline") or []) >= 2:
            # Si lo cacheado era un fallback lineal de 2 puntos, intentar refrescar con calles reales
            if cached_route.get("source") != "haversine_fallback":
                return cached_route, True

        fresh_route = await external_clients.get_route(origin_lat, origin_lng, dest_lat, dest_lng)
        cache_service.set_route(tenant_id, origin_lat, origin_lng, dest_lat, dest_lng, fresh_route)
        return fresh_route, False

    async def quote(self, tenant_id: str, payload: FareQuoteRequest) -> dict[str, Any]:
        cache_hits = {"bcv_rate": False, "origin_geocode": False, "destination_geocode": False, "route": False}

        o_lat, o_lng = payload.origin_lat, payload.origin_lng
        d_lat, d_lng = payload.destination_lat, payload.destination_lng
        origin_addr = payload.origin_address
        dest_addr = payload.destination_address

        # Geocodificación si faltan coordenadas
        if (o_lat is None or o_lng is None) and origin_addr:
            geo_o = await self.geocode_address(tenant_id, origin_addr)
            o_lat, o_lng = geo_o["lat"], geo_o["lng"]
            origin_addr = geo_o["display_name"]
            cache_hits["origin_geocode"] = geo_o["cached"]

        if (d_lat is None or d_lng is None) and dest_addr:
            geo_d = await self.geocode_address(tenant_id, dest_addr)
            d_lat, d_lng = geo_d["lat"], geo_d["lng"]
            dest_addr = geo_d["display_name"]
            cache_hits["destination_geocode"] = geo_d["cached"]

        if o_lat is None or o_lng is None or d_lat is None or d_lng is None:
            raise HTTPException(
                status_code=422,
                detail="Debe suministrar coordenadas (lat/lng) o direcciones válidas de origen y destino.",
            )

        # Validación estricta de Venezuela (422)
        assert_venezuela(o_lat, o_lng, "coordenadas de origen")
        assert_venezuela(d_lat, d_lng, "coordenadas de destino")

        # Ruta OSRM (calles reales) + Tasa BCV en paralelo (con caché Redis -> fallback automático)
        (route_data, route_cached), (bcv_data, bcv_cached) = await asyncio.gather(
            self.get_route_data(tenant_id, o_lat, o_lng, d_lat, d_lng),
            self.get_bcv_rate(tenant_id),
        )
        cache_hits["route"] = route_cached
        cache_hits["bcv_rate"] = bcv_cached
        bcv_rate = float(bcv_data["rate"])

        distance_km = float(route_data["distance_km"])
        duration_min = int(route_data["duration_min"])

        categories = []
        for code, meta in CATEGORY_META.items():
            usd = self.calculate_usd(distance_km, code)
            ves = round(usd * bcv_rate, 2)
            categories.append(
                {
                    "code": code,
                    "label": meta["label"],
                    "subtitle": meta["subtitle"],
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
