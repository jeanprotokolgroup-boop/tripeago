"""Verificación de JWT compartido y clave interna X-Internal-Key."""
from dataclasses import dataclass
from typing import Optional
import jwt
from fastapi import Header, HTTPException, Depends

from app.config import settings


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
        if not role or not sub:
            raise HTTPException(status_code=401, detail="JWT sin claims obligatorios (sub, role)")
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
