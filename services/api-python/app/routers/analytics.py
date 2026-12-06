from fastapi import APIRouter, Depends, Query

from app.security import AuthContext, require_admin, verify_jwt_or_internal
from app.services.analytics_service import analytics_service

router = APIRouter(prefix="/analytics", tags=["Analytics & Reports (CU-18)"])


@router.get("/metrics")
async def get_trip_metrics(auth: AuthContext = Depends(require_admin)):
    return await analytics_service.trip_metrics(auth.tenant_id)


@router.get("/drivers/ranking")
def get_driver_ranking(
    limit: int = Query(default=10, ge=1, le=50),
    auth: AuthContext = Depends(require_admin),
):
    return {"ranking": analytics_service.driver_ranking(auth.tenant_id, limit=limit)}


@router.get("/alerts")
def get_recent_alerts(
    limit: int = Query(default=50, ge=1, le=100),
    auth: AuthContext = Depends(require_admin),
):
    return {"alerts": analytics_service.recent_alerts(auth.tenant_id, limit=limit)}


@router.get("/trips/{trip_id}/route")
async def get_trip_route(
    trip_id: str,
    auth: AuthContext = Depends(verify_jwt_or_internal),
):
    return await analytics_service.trip_route(auth.tenant_id, trip_id)
