"""Conexiones a PostgreSQL 18 con aislamiento estricto RLS (SET LOCAL app.tenant_id)."""
from contextlib import contextmanager
import uuid
import psycopg
from psycopg.rows import dict_row
from fastapi import HTTPException

from app.config import settings


def validate_tenant_uuid(tenant_id: str) -> str:
    try:
        return str(uuid.UUID(str(tenant_id)))
    except ValueError as exc:
        raise HTTPException(status_code=400, detail="tenant_id inválido para contexto RLS") from exc


@contextmanager
def tenant_connection(tenant_id: str):
    """Abre una transacción PostgreSQL aplicando SET LOCAL app.tenant_id."""
    safe_tenant = validate_tenant_uuid(tenant_id)
    conn = psycopg.connect(settings.database_url, row_factory=dict_row, connect_timeout=3)
    try:
        with conn.transaction():
            with conn.cursor() as cur:
                cur.execute("SELECT set_config('app.tenant_id', %s, true)", (safe_tenant,))
            yield conn
    finally:
        conn.close()


def check_db_health() -> bool:
    try:
        with psycopg.connect(settings.database_url, connect_timeout=2) as conn:
            with conn.cursor() as cur:
                cur.execute("SELECT 1")
                row = cur.fetchone()
                return bool(row and row[0] == 1)
    except Exception:
        return False
