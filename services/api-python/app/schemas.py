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
    tenant_id: Optional[str] = None
    trip_id: str
    driver_id: str
    lat: float
    lng: float
    speed_kmh: float = Field(default=0.0, ge=0.0)
    heading: float = Field(default=0.0, ge=0.0, le=360.0)
    accuracy_m: float = Field(default=10.0, ge=0.0)
    recorded_at: Optional[datetime] = None


class FinalizeTripRequest(BaseModel):
    tenant_id: Optional[str] = None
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
