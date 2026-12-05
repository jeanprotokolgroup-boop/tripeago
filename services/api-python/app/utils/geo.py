"""Utilidades geoespaciales: límites de Venezuela, Haversine y desvío de ruta."""
import math
from fastapi import HTTPException

VENEZUELA_MIN_LAT = 0.6
VENEZUELA_MAX_LAT = 12.2
VENEZUELA_MIN_LNG = -73.4
VENEZUELA_MAX_LNG = -59.8


def is_inside_venezuela(lat: float, lng: float) -> bool:
    return (
        VENEZUELA_MIN_LAT <= lat <= VENEZUELA_MAX_LAT
        and VENEZUELA_MIN_LNG <= lng <= VENEZUELA_MAX_LNG
    )


def assert_venezuela(lat: float, lng: float, label: str = "coordenadas") -> None:
    if not is_inside_venezuela(lat, lng):
        raise HTTPException(
            status_code=422,
            detail=(
                f"Las {label} ({lat}, {lng}) están fuera de Venezuela "
                f"(lat {VENEZUELA_MIN_LAT}..{VENEZUELA_MAX_LAT}, "
                f"lng {VENEZUELA_MIN_LNG}..{VENEZUELA_MAX_LNG})"
            ),
        )


def haversine_km(lat1: float, lng1: float, lat2: float, lng2: float) -> float:
    r = 6371.0
    phi1 = math.radians(lat1)
    phi2 = math.radians(lat2)
    dphi = math.radians(lat2 - lat1)
    dlambda = math.radians(lng2 - lng1)
    a = math.sin(dphi / 2) ** 2 + math.cos(phi1) * math.cos(phi2) * math.sin(dlambda / 2) ** 2
    return r * 2 * math.atan2(math.sqrt(a), math.sqrt(1 - a))


def point_to_segment_distance_meters(
    px: float, py: float, ax: float, ay: float, bx: float, by: float
) -> float:
    """
    Calcula la distancia aproximada en metros desde un punto (px=lat, py=lng)
    hasta el segmento lineal origen (ax, ay) -> destino (bx, by) usando
    proyección equirectangular local (precisa para trayectos urbanos en Venezuela).
    """
    avg_lat_rad = math.radians((ax + bx + px) / 3.0)
    meters_per_deg_lat = 111320.0
    meters_per_deg_lng = 111320.0 * math.cos(avg_lat_rad)

    ax_m, ay_m = ax * meters_per_deg_lat, ay * meters_per_deg_lng
    bx_m, by_m = bx * meters_per_deg_lat, by * meters_per_deg_lng
    px_m, py_m = px * meters_per_deg_lat, py * meters_per_deg_lng

    dx = bx_m - ax_m
    dy = by_m - ay_m
    seg_len_sq = dx * dx + dy * dy
    if seg_len_sq == 0:
        return math.hypot(px_m - ax_m, py_m - ay_m)

    t = max(0.0, min(1.0, ((px_m - ax_m) * dx + (py_m - ay_m) * dy) / seg_len_sq))
    proj_x = ax_m + t * dx
    proj_y = ay_m + t * dy
    return math.hypot(px_m - proj_x, py_m - proj_y)
