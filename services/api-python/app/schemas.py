"""Esquemas Pydantic 2.14 para TripeaGo Python FastAPI."""
from datetime import datetime
from typing import Any, Literal, Optional
from pydantic import BaseModel, Field


VehicleCategory = Literal["standard", "comfort", "xl", "moto"]


class FareQuoteRequest(BaseModel):
    origin_lat: Optional[float] = None
    origin_lng: Optional[float] = None
    destination_lat: Optional[float] = None
    destination_lng: Optional[float] = None
    origin_address: Optional[str] = None
    destination_address: Optional[str] = None
    vehicle_category: VehicleCategory = "standard"


class TelemetryPointIn(BaseModel):
    trip_id: str
    driver_id: str
    lat: float
    lng: float
    speed_kmh: float = Field(default=0.0, ge=0.0)
    heading: float = Field(default=0.0, ge=0.0, le=360.0)
    accuracy_m: float = Field(default=10.0, ge=0.0)
    recorded_at: Optional[datetime] = None


class FinalizeTripRequest(BaseModel):
    trip_id: str
    vehicle_category: VehicleCategory = "standard"
    estimated_distance_km: float = Field(default=1.0, ge=0.0)
    estimated_fare_usd: float = Field(default=2.5, ge=0.0)
    exchange_rate_bcv: Optional[float] = None


class GeocodeResponse(BaseModel):
    query: str
    lat: float
    lng: float
    display_name: str
    cached: bool = False
    source: str = "nominatim"


class AlertEventOut(BaseModel):
    id: str
    trip_id: str
    driver_id: Optional[str] = None
    event_type: str
    severity: str
    message: str
    lat: Optional[float] = None
    lng: Optional[float] = None
    metadata: dict[str, Any] = {}
    created_at: datetime


class TariffConfigIn(BaseModel):
    code: str = Field(min_length=2, max_length=40)
    name: str = Field(min_length=2, max_length=80)
    desc: str = Field(default="", max_length=240)
    minima: float = Field(default=2.0, ge=0.5, le=200.0)
    base_m: int = Field(default=1000, ge=0, le=50000)
    km: float = Field(default=0.85, ge=0.1, le=50.0)
    metro: float = Field(default=0.00085, ge=0.00005, le=0.5)
    recargo_8pm: float = Field(default=15.0, ge=0.0, le=200.0)
    recargo_11pm: float = Field(default=25.0, ge=0.0, le=200.0)
    recargo_feriado: float = Field(default=20.0, ge=0.0, le=200.0)


class ManualAlertIn(BaseModel):
    trip_id: str
    motivo_alerta: Literal["cambio_ruta", "cancelacion_carrera", "otros"] = "cambio_ruta"
    observacion: Optional[str] = Field(default="", max_length=240)
    lat: Optional[float] = None
    lng: Optional[float] = None
    reporter_id: Optional[str] = None
