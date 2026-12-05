"""Punto de entrada del microservicio TripeaGo API Python (FastAPI 0.165.1 + Uvicorn)."""
from contextlib import asynccontextmanager
import logging
from fastapi import FastAPI

from app.db import close_db_pool
from app.routers import analytics, fares, health, telemetry
from app.services.external_clients import external_clients

logging.basicConfig(
    level=logging.INFO,
    format="%(asctime)s [%(levelname)s] %(name)s: %(message)s",
)


@asynccontextmanager
async def lifespan(_app: FastAPI):
    yield
    await external_clients.close()
    close_db_pool()


app = FastAPI(
    title="TripeaGo API Python",
    description="Servicio de cotización (Nominatim/OSRM/BCV), telemetría GPS, alertas y analítica multitenant.",
    version="1.0.0",
    lifespan=lifespan,
    telemetry={"tracing": False, "metrics": False, "logs": False, "operation_spans": False},
)

app.include_router(health.router)
app.include_router(fares.router)
app.include_router(telemetry.router)
app.include_router(analytics.router)
