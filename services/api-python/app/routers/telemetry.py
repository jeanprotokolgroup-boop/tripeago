from fastapi import APIRouter, Depends, Header

from app.schemas import FinalizeTripRequest, TelemetryPointIn
from app.security import AuthContext, require_internal_key, verify_jwt_or_internal
from app.services.telemetry_service import telemetry_service

router = APIRouter(tags=["Telemetry (CU-12 / CU-13 / CU-17)"])


@router.post("/telemetry/points")
async def ingest_telemetry_point(
    point: TelemetryPointIn,
    auth: AuthContext = Depends(verify_jwt_or_internal),
    x_callback_base_url: str | None = Header(default=None, alias="X-Callback-Base-Url"),
):
    """CU-13/17: Recibe punto GPS, persiste en telemetry_points, evalúa alertas y notifica a Node."""
    tenant_id = point.tenant_id if auth.is_internal and point.tenant_id else auth.tenant_id
    callback_url = x_callback_base_url if auth.is_internal else None
    return await telemetry_service.ingest_point(tenant_id, point, node_callback_url=callback_url)


@router.post("/internal/telemetry/finalize")
async def finalize_trip_telemetry(
    req: FinalizeTripRequest,
    auth: AuthContext = Depends(require_internal_key),
):
    """CU-12 (interno): Calcula distancia real recorrida y tarifa final USD/Bs al completar viaje."""
    tenant_id = req.tenant_id or auth.tenant_id
    return await telemetry_service.finalize_trip(tenant_id, req)
