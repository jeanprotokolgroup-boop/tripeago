"""Conexiones pooled a PostgreSQL 18 con transacciones ACID."""
from contextlib import contextmanager
import threading
from psycopg.rows import dict_row
from psycopg_pool import ConnectionPool

from app.config import settings

_pool_lock = threading.Lock()
_pool: ConnectionPool | None = None


def _get_pool() -> ConnectionPool:
    global _pool
    if _pool is None:
        with _pool_lock:
            if _pool is None:
                _pool = ConnectionPool(
                    conninfo=settings.database_url,
                    min_size=1,
                    max_size=8,
                    timeout=5.0,
                    max_idle=300.0,
                    kwargs={"row_factory": dict_row, "connect_timeout": 3},
                    open=True,
                )
    return _pool


def close_db_pool() -> None:
    global _pool
    with _pool_lock:
        if _pool is not None:
            _pool.close()
            _pool = None


@contextmanager
def db_connection():
    """Obtiene una conexión del pool dentro de una transacción ACID."""
    with _get_pool().connection() as conn:
        with conn.transaction():
            yield conn


def check_db_health() -> bool:
    try:
        with _get_pool().connection(timeout=2.0) as conn:
            with conn.cursor() as cur:
                cur.execute("SELECT 1 AS ok")
                row = cur.fetchone()
                return bool(row and row.get("ok") == 1)
    except Exception:
        return False
