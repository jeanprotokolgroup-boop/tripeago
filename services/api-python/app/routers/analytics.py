from fastapi import APIRouter, Depends, Query

from app.security import AuthContext, require_admin, verify_jwt_or_internal
from app.services.analytics_service import analytics_service

router = APIRouter(prefix="/analytics", tags=["Analytics & Reports (CU-18)"])


@router.get("/metrics")
async def get_trip_metrics(_auth: AuthContext = Depends(require_admin)):
    return await analytics_service.trip_metrics()


@router.get("/drivers/ranking")
def get_driver_ranking(
    limit: int = Query(default=10, ge=1, le=50),
    _auth: AuthContext = Depends(require_admin),
):
    return {"ranking": analytics_service.driver_ranking(limit=limit)}


@router.get("/alerts")
def get_recent_alerts(
    limit: int = Query(default=50, ge=1, le=100),
    _auth: AuthContext = Depends(require_admin),
):
    return {"alerts": analytics_service.recent_alerts(limit=limit)}


@router.get("/trips/{trip_id}/route")
async def get_trip_route(
    trip_id: str,
    _auth: AuthContext = Depends(verify_jwt_or_internal),
):
    return await analytics_service.trip_route(trip_id)
