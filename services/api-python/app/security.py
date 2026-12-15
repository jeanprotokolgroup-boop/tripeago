"""Verificación de JWT compartido y clave interna X-Internal-Key."""
from dataclasses import dataclass
from typing import Optional
import jwt
from fastapi import Header, HTTPException, Depends

from app.config import settings
from app.db import db_connection


@dataclass
class AuthContext:
    user_id: Optional[str]
    role: str
    is_internal: bool = False


def verify_jwt_or_internal(
    authorization: Optional[str] = Header(default=None),
    x_internal_key: Optional[str] = Header(default=None, alias="X-Internal-Key"),
) -> AuthContext:
    """Permite llamadas con Bearer JWT o llamadas servicio-a-servicio con X-Internal-Key."""
    if authorization and authorization.startswith("Bearer "):
        token = authorization[7:].strip()
        try:
            payload = jwt.decode(token, settings.jwt_secret, algorithms=["HS256"])
        except jwt.PyJWTError as exc:
            raise HTTPException(status_code=401, detail="JWT inválido o expirado") from exc

        role = payload.get("role")
        sub = payload.get("sub")
        sid = payload.get("sid")
        token_email = str(payload.get("email") or "").strip().lower()
        if not role or not sub or not sid:
            raise HTTPException(status_code=401, detail="JWT sin claims obligatorios (sub, role, sid)")

        with db_connection() as conn:
            with conn.cursor() as cur:
                cur.execute(
                    """
                    SELECT id, email, role, is_active, active_session_id,
                           (active_session_expires_at IS NOT NULL AND active_session_expires_at > NOW()) AS session_not_expired
                    FROM users
                    WHERE id = %s
                    LIMIT 1
                    """,
                    (str(sub),),
                )
                row = cur.fetchone()

        if not row or not row.get("is_active"):
            raise HTTPException(status_code=401, detail="Tu cuenta se encuentra inactiva.")
        if str(row.get("role")) != str(role) or (
            token_email and str(row.get("email") or "").strip().lower() != token_email
        ):
            raise HTTPException(status_code=401, detail="La sesión no coincide con el correo y rol del usuario.")
        if (
            not row.get("active_session_id")
            or str(row.get("active_session_id")) != str(sid)
            or not row.get("session_not_expired")
        ):
            raise HTTPException(
                status_code=401,
                detail="Tu sesión ya no está activa o fue cerrada desde otro navegador/dispositivo.",
            )

        return AuthContext(user_id=sub, role=role, is_internal=False)

    if x_internal_key and x_internal_key == settings.internal_service_key:
        return AuthContext(user_id=None, role="internal", is_internal=True)

    raise HTTPException(status_code=401, detail="Autenticación requerida (Bearer JWT o X-Internal-Key)")


def require_internal_key(
    x_internal_key: Optional[str] = Header(default=None, alias="X-Internal-Key"),
) -> AuthContext:
    if not x_internal_key or x_internal_key != settings.internal_service_key:
        raise HTTPException(status_code=401, detail="Clave interna inválida (X-Internal-Key)")
    return AuthContext(user_id=None, role="internal", is_internal=True)


def require_admin(auth: AuthContext = Depends(verify_jwt_or_internal)) -> AuthContext:
    if auth.role not in ("admin", "internal"):
        raise HTTPException(status_code=403, detail="Acceso restringido a administradores")
    return auth
