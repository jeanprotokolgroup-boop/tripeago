"""Configuración centralizada del microservicio Python FastAPI."""
from pydantic import field_validator
from pydantic_settings import BaseSettings, SettingsConfigDict


def _normalize_service_url(value: str) -> str:
    clean = (value or "").strip().rstrip("/")
    if not clean:
        return "http://localhost:3001"
    if clean.startswith(("http://", "https://")):
        return clean
    scheme = "http://" if (":" in clean and ".onrender.com" not in clean) else "https://"
    return f"{scheme}{clean}"


class Settings(BaseSettings):
    model_config = SettingsConfigDict(env_file=".env", extra="ignore")

    app_env: str = "development"
    port: int = 8001
    default_tenant_id: str = "11111111-1111-4111-8111-111111111111"

    database_url: str = "postgresql://tripeago_python:tripeago_python_pass@localhost:5432/tripeago"
    redis_url: str = "redis://:tripeago_redis_pass@localhost:6379/0"

    jwt_secret: str = "tripeago_super_secret_jwt_key_change_me_2026_min_32_chars"
    internal_service_key: str = "tripeago_internal_x_key_change_me_2026"
    node_api_url: str = "http://localhost:3001"

    @field_validator("node_api_url", mode="before")
    @classmethod
    def normalize_node_api_url(cls, value: str) -> str:
        return _normalize_service_url(str(value))

    http_client_timeout_seconds: float = 2.0
    nominatim_url: str = "https://nominatim.openstreetmap.org"
    osrm_url: str = "https://router.project-osrm.org"
    bcv_rate_url: str = "https://ve.dolarapi.com/v1/dolares/oficial"
    bcv_fallback_rate: float = 47.00

    fare_base_usd: float = 2.00
    fare_per_km_usd: float = 0.65
    fare_min_usd: float = 2.50

    speed_limit_kmh: float = 95.0
    signal_loss_seconds: int = 25
    route_deviation_meters: float = 500.0


settings = Settings()
