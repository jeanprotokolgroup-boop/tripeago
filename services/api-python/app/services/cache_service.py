"""
CacheService — Caché temporal en Redis 8.12.0 con TTL y prefijo `tenant:{tenant_id}:...`.
Si Redis cae o no responde, cada método degrada silenciosamente a cache-miss para
que Python consulte las fuentes externas directamente sin interrumpir el servicio.
"""
import hashlib
import json
import logging
from typing import Any, Optional
import redis

from app.config import settings

logger = logging.getLogger("tripeago.cache")

TTL_BCV_RATE = 1800      # 30 minutos
TTL_GEOCODE = 86400      # 24 horas
TTL_ROUTE = 3600         # 1 hora


class CacheService:
    def __init__(self) -> None:
        self._client: Optional[redis.Redis] = None
        self._connect()

    def _connect(self) -> None:
        try:
            self._client = redis.Redis.from_url(
                settings.redis_url,
                decode_responses=True,
                socket_connect_timeout=1.0,
                socket_timeout=1.0,
                retry_on_timeout=False,
            )
        except Exception as exc:
            logger.warning("No se pudo inicializar cliente Redis (modo degradado): %s", exc)
            self._client = None

    def is_healthy(self) -> bool:
        if not self._client:
            return False
        try:
            return bool(self._client.ping())
        except Exception:
            return False

    @staticmethod
    def _prefixed(tenant_id: str, suffix: str) -> str:
        return f"tenant:{tenant_id}:{suffix}"

    def get(self, tenant_id: str, suffix: str) -> Optional[Any]:
        if not self._client:
            return None
        try:
            raw = self._client.get(self._prefixed(tenant_id, suffix))
            return json.loads(raw) if raw is not None else None
        except Exception as exc:
            logger.debug("Redis GET fallback (sin caché): %s", exc)
            return None

    def set(self, tenant_id: str, suffix: str, value: Any, ttl_seconds: int) -> bool:
        if not self._client:
            return False
        try:
            self._client.setex(
                self._prefixed(tenant_id, suffix),
                ttl_seconds,
                json.dumps(value),
            )
            return True
        except Exception as exc:
            logger.debug("Redis SET omitido (modo degradado): %s", exc)
            return False

    # --- Helpers de dominio (rate, geocode, route) ---
    def get_rate(self, tenant_id: str) -> Optional[dict[str, Any]]:
        return self.get(tenant_id, "cache:bcv_rate")

    def set_rate(self, tenant_id: str, data: dict[str, Any]) -> bool:
        return self.set(tenant_id, "cache:bcv_rate", data, TTL_BCV_RATE)

    def get_geocode(self, tenant_id: str, query: str) -> Optional[dict[str, Any]]:
        digest = hashlib.sha256(query.strip().lower().encode("utf-8")).hexdigest()[:20]
        return self.get(tenant_id, f"cache:geocode:{digest}")

    def set_geocode(self, tenant_id: str, query: str, data: dict[str, Any]) -> bool:
        digest = hashlib.sha256(query.strip().lower().encode("utf-8")).hexdigest()[:20]
        return self.set(tenant_id, f"cache:geocode:{digest}", data, TTL_GEOCODE)

    def get_places_search(self, tenant_id: str, query: str) -> Optional[list[dict[str, Any]]]:
        digest = hashlib.sha256(query.strip().lower().encode("utf-8")).hexdigest()[:20]
        return self.get(tenant_id, f"cache:places:{digest}")

    def set_places_search(self, tenant_id: str, query: str, data: list[dict[str, Any]]) -> bool:
        digest = hashlib.sha256(query.strip().lower().encode("utf-8")).hexdigest()[:20]
        return self.set(tenant_id, f"cache:places:{digest}", data, TTL_GEOCODE)

    def get_reverse_geocode(self, tenant_id: str, lat: float, lng: float) -> Optional[dict[str, Any]]:
        return self.get(tenant_id, f"cache:rev:{lat:.4f},{lng:.4f}")

    def set_reverse_geocode(self, tenant_id: str, lat: float, lng: float, data: dict[str, Any]) -> bool:
        return self.set(tenant_id, f"cache:rev:{lat:.4f},{lng:.4f}", data, TTL_GEOCODE)

    def get_route(
        self, tenant_id: str, o_lat: float, o_lng: float, d_lat: float, d_lng: float
    ) -> Optional[dict[str, Any]]:
        route_key = f"cache:route:{o_lat:.4f},{o_lng:.4f}:{d_lat:.4f},{d_lng:.4f}"
        return self.get(tenant_id, route_key)

    def set_route(
        self, tenant_id: str, o_lat: float, o_lng: float, d_lat: float, d_lng: float, data: dict[str, Any]
    ) -> bool:
        route_key = f"cache:route:{o_lat:.4f},{o_lng:.4f}:{d_lat:.4f},{d_lng:.4f}"
        return self.set(tenant_id, route_key, data, TTL_ROUTE)


cache_service = CacheService()
