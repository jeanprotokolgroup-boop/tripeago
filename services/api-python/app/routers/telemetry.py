from fastapi import APIRouter, Depends, Header

from app.schemas import FinalizeTripRequest, ManualAlertIn, TelemetryPointIn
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
    callback_url = x_callback_base_url if auth.is_internal else None
    return await telemetry_service.ingest_point(point, node_callback_url=callback_url)


@router.post("/telemetry/alerts/manual")
async def create_manual_alert(
    payload: ManualAlertIn,
    auth: AuthContext = Depends(verify_jwt_or_internal),
    x_callback_base_url: str | None = Header(default=None, alias="X-Callback-Base-Url"),
):
    """Figma 6b: Registra alerta manual en ruta enviada por el pasajero y la despacha a Node."""
    callback_url = x_callback_base_url if auth.is_internal else None
    return await telemetry_service.record_manual_alert(
        trip_id=payload.trip_id,
        motivo_alerta=payload.motivo_alerta,
        observacion=payload.observacion or "",
        lat=payload.lat,
        lng=payload.lng,
        reporter_id=payload.reporter_id or auth.user_id,
        node_callback_url=callback_url,
    )


@router.post("/internal/telemetry/finalize")
async def finalize_trip_telemetry(
    req: FinalizeTripRequest,
    _auth: AuthContext = Depends(require_internal_key),
):
    """CU-12 (interno): Calcula distancia real recorrida y tarifa final USD/Bs al completar viaje."""
    return await telemetry_service.finalize_trip(req)
