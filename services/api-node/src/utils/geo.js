// Coordenadas aproximadas del territorio de la República Bolivariana de Venezuela
export const VENEZUELA_BOUNDS = {
  minLat: 0.6,
  maxLat: 12.2,
  minLng: -73.4,
  maxLng: -59.8,
};

export function isInsideVenezuela(lat, lng) {
  const numLat = Number(lat);
  const numLng = Number(lng);
  if (!Number.isFinite(numLat) || !Number.isFinite(numLng)) {
    return false;
  }
  return (
    numLat >= VENEZUELA_BOUNDS.minLat &&
    numLat <= VENEZUELA_BOUNDS.maxLat &&
    numLng >= VENEZUELA_BOUNDS.minLng &&
    numLng <= VENEZUELA_BOUNDS.maxLng
  );
}

export function assertVenezuelaCoordinates(lat, lng, label = 'coordenadas') {
  if (!isInsideVenezuela(lat, lng)) {
    const err = new Error(
      `Las ${label} (${lat}, ${lng}) están fuera del territorio de Venezuela (lat 0.6..12.2, lng -73.4..-59.8)`
    );
    err.status = 422;
    err.code = 'OUTSIDE_VENEZUELA';
    throw err;
  }
}

export function haversineKm(lat1, lng1, lat2, lng2) {
  const R = 6371.0;
  const toRad = (deg) => (deg * Math.PI) / 180;
  const dLat = toRad(lat2 - lat1);
  const dLng = toRad(lng2 - lng1);
  const a =
    Math.sin(dLat / 2) ** 2 +
    Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLng / 2) ** 2;
  return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
}
