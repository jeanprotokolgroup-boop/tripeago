from fastapi import APIRouter, Depends, Query

from app.schemas import FareQuoteRequest
from app.security import AuthContext, verify_jwt_or_internal
from app.services.fare_service import fare_service

router = APIRouter(prefix="/fares", tags=["Fares & Quote (CU-04)"])


@router.post("/quote")
async def quote_fare(
    payload: FareQuoteRequest,
    _auth: AuthContext = Depends(verify_jwt_or_internal),
):
    """CU-04: Cotiza tarifa estimada en Venezuela (OSRM/Haversine + BCV + caché Redis)."""
    return await fare_service.quote(payload)


@router.get("/rate")
async def current_bcv_rate(_auth: AuthContext = Depends(verify_jwt_or_internal)):
    rate_data, cached = await fare_service.get_bcv_rate()
    return {**rate_data, "cached": cached}


@router.get("/geocode")
async def geocode_address(
    q: str = Query(..., min_length=2, description="Dirección en Venezuela"),
    _auth: AuthContext = Depends(verify_jwt_or_internal),
):
    return await fare_service.geocode_address(q)


@router.get("/autocomplete")
async def autocomplete_places(
    q: str = Query(..., min_length=2, description="Calle, sector o localidad en Venezuela"),
    limit: int = Query(default=6, ge=1, le=10),
    _auth: AuthContext = Depends(verify_jwt_or_internal),
):
    """Sugerencias de calles, avenidas y localidades para Origen/Destino."""
    return await fare_service.search_places(q, limit=limit)


@router.get("/reverse")
async def reverse_geocode_coords(
    lat: float = Query(...),
    lng: float = Query(...),
    _auth: AuthContext = Depends(verify_jwt_or_internal),
):
    """Resuelve nombre de calle y localidad para unas coordenadas GPS dentro de Venezuela."""
    return await fare_service.reverse_geocode(lat, lng)


@router.get("/route")
async def get_street_route(
    origin_lat: float = Query(...),
    origin_lng: float = Query(...),
    destination_lat: float = Query(...),
    destination_lng: float = Query(...),
    _auth: AuthContext = Depends(verify_jwt_or_internal),
):
    """Devuelve la geometría real por calles (OSRM/OSM) con caché Redis."""
    route_data, cached = await fare_service.get_route_data(
        origin_lat, origin_lng, destination_lat, destination_lng
    )
    return {**route_data, "cached": cached}
