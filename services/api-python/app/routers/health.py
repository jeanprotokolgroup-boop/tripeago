from datetime import datetime, timezone
from fastapi import APIRouter
from fastapi.responses import JSONResponse

from app.db import check_db_health
from app.services.cache_service import cache_service

router = APIRouter(tags=["Health"])


@router.get("/health")
def health():
    db_ok = check_db_health()
    redis_ok = cache_service.is_healthy()
    status_code = 200 if db_ok else 503
    return JSONResponse(
        status_code=status_code,
        content={
            "service": "tripeago-api-python",
            "status": "ok" if db_ok else "degraded",
            "postgres": "connected" if db_ok else "disconnected",
            "redis": "connected" if redis_ok else "degraded_unavailable",
            "timestamp": datetime.now(timezone.utc).isoformat(),
        },
    )
