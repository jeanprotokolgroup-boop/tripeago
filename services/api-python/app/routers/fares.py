from fastapi import APIRouter, Depends, Query

from app.schemas import FareQuoteRequest
from app.security import AuthContext, verify_jwt_or_internal
from app.services.fare_service import fare_service

router = APIRouter(prefix="/fares", tags=["Fares & Quote (CU-04)"])


@router.post("/quote")
async def quote_fare(
    payload: FareQuoteRequest,
    auth: AuthContext = Depends(verify_jwt_or_internal),
):
    """CU-04: Cotiza tarifa estimada en Venezuela (OSRM/Haversine + BCV + caché Redis)."""
    return await fare_service.quote(auth.tenant_id, payload)


@router.get("/rate")
async def current_bcv_rate(auth: AuthContext = Depends(verify_jwt_or_internal)):
    rate_data, cached = await fare_service.get_bcv_rate(auth.tenant_id)
    return {**rate_data, "cached": cached}


@router.get("/geocode")
async def geocode_address(
    q: str = Query(..., min_length=2, description="Dirección en Venezuela"),
    auth: AuthContext = Depends(verify_jwt_or_internal),
):
    return await fare_service.geocode_address(auth.tenant_id, q)
