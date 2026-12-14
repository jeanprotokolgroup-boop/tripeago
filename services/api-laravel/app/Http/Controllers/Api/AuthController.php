<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\JwtTokenService;
use App\Support\AuditLogger;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AuthController extends Controller
{
    public function __construct(
        private readonly JwtTokenService $jwt,
        private readonly AuditLogger $audit,
    ) {
    }

    /**
     * CU-01: Registro de usuario (passenger o driver; driver inicia en pending).
     */
    public function register(Request $request): JsonResponse
    {
        $email = trim((string) $request->input('email', ''));
        $password = (string) $request->input('password', '');
        $fullName = trim((string) $request->input('full_name', ''));
        $phone = $request->input('phone');
        $role = trim((string) $request->input('role', 'passenger')) ?: 'passenger';
        $licenseNumber = trim((string) $request->input('license_number', ''));

        if ($email === '' || $password === '' || $fullName === '') {
            return response()->json(['error' => 'email, password y full_name son obligatorios'], 422);
        }
        if (mb_strlen($password) < 6) {
            return response()->json(['error' => 'La contraseña debe tener al menos 6 caracteres'], 422);
        }
        if (! in_array($role, ['passenger', 'driver'], true)) {
            return response()->json(['error' => 'Rol de registro permitido: passenger o driver'], 422);
        }
        if ($role === 'driver' && $licenseNumber === '') {
            return response()->json(['error' => 'license_number es obligatorio para registrar un conductor'], 422);
        }

        $normalizedEmail = mb_strtolower($email);
        $passwordHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);

        try {
            $created = DB::transaction(function () use (
                $normalizedEmail,
                $passwordHash,
                $fullName,
                $phone,
                $role,
                $licenseNumber
            ) {
                $cleanPhone = is_string($phone) && trim($phone) !== '' ? trim($phone) : null;

                $user = DB::selectOne(
                    'INSERT INTO users (email, password_hash, full_name, phone, role)
                     VALUES (?, ?, ?, ?, ?)
                     RETURNING id, email, full_name, phone, role, avatar_url, is_active, created_at',
                    [$normalizedEmail, $passwordHash, $fullName, $cleanPhone, $role]
                );

                $driverProfile = null;
                if ($role === 'driver') {
                    $driverProfile = DB::selectOne(
                        "INSERT INTO driver_profiles (user_id, license_number, approval_status, is_online)
                         VALUES (?, ?, 'pending', FALSE)
                         RETURNING id, license_number, approval_status, is_online, rating_avg, rating_count",
                        [$user->id, $licenseNumber]
                    );
                }

                return [
                    'user' => (array) $user,
                    'driver_profile' => $driverProfile ? (array) $driverProfile : null,
                ];
            });
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? null) === '23505' || str_contains($e->getMessage(), '23505')) {
                return response()->json([
                    'error' => 'El correo electrónico ya está registrado.',
                    'code' => 'EMAIL_EXISTS',
                ], 409);
            }
            throw $e;
        }

        $token = $this->jwt->issueUserToken($created['user']);

        $this->audit->record($request, 'auth.register', 'user', $created['user']['id'], 'success', $created['user']['id']);

        return response()->json([
            'token' => $token,
            'user' => $created['user'],
            'driver_profile' => $created['driver_profile'],
        ], 201);
    }

    /**
     * CU-01: Inicio de sesión con rate limit en caché + bcrypt + JWT HS256 compartido.
     */
    public function login(Request $request): JsonResponse
    {
        $email = trim((string) $request->input('email', ''));
        $password = (string) $request->input('password', '');

        if ($email === '' || $password === '') {
            return response()->json(['error' => 'email y password son requeridos'], 422);
        }

        $normalizedEmail = mb_strtolower($email);
        $maxAttempts = max(1, (int) config('services.tripeago.login_max_attempts', 8));
        $lockTtl = max(15, (int) config('services.tripeago.login_lock_ttl_seconds', 60));
        $rateKey = 'tripeago:login_attempts:' . sha1($normalizedEmail);

        $attempts = (int) Cache::get($rateKey, 0);
        if ($attempts >= $maxAttempts) {
            return response()->json([
                'error' => 'Demasiados intentos fallidos de inicio de sesión. Intenta más tarde.',
                'code' => 'TOO_MANY_LOGIN_ATTEMPTS',
            ], 429);
        }

        $result = DB::transaction(function () use ($normalizedEmail) {
            $user = DB::selectOne(
                'SELECT id, email, password_hash, full_name, phone, role, avatar_url, is_active
                 FROM users
                 WHERE email = ?
                 LIMIT 1',
                [$normalizedEmail]
            );

            if (! $user) {
                return null;
            }

            $driverProfile = null;
            $vehicle = null;
            if ($user->role === 'driver') {
                $driverProfile = DB::selectOne(
                    'SELECT id, license_number, approval_status, is_online, rating_avg, rating_count
                     FROM driver_profiles
                     WHERE user_id = ?
                     LIMIT 1',
                    [$user->id]
                );
                if ($driverProfile) {
                    $vehicle = DB::selectOne(
                        'SELECT id, plate, brand, model, year, color, category, seats, is_active
                         FROM vehicles
                         WHERE driver_profile_id = ? AND is_active = TRUE
                         LIMIT 1',
                        [$driverProfile->id]
                    );
                }
            }

            return [
                'user' => (array) $user,
                'driver_profile' => $driverProfile ? (array) $driverProfile : null,
                'vehicle' => $vehicle ? (array) $vehicle : null,
            ];
        });

        $passwordValid = $result !== null
            && isset($result['user']['password_hash'])
            && password_verify($password, (string) $result['user']['password_hash']);

        if (! $result || ! $passwordValid) {
            $newCount = $attempts + 1;
            Cache::put($rateKey, $newCount, now()->addSeconds($lockTtl));

            $this->audit->record($request, 'auth.login', 'user', $normalizedEmail, 'failure');

            return response()->json([
                'error' => 'Credenciales inválidas',
                'code' => 'INVALID_CREDENTIALS',
                'details' => [
                    'attempts' => $newCount,
                    'remaining' => max(0, $maxAttempts - $newCount),
                ],
            ], 401);
        }

        if (! ($result['user']['is_active'] ?? false)) {
            return response()->json([
                'error' => 'Tu cuenta se encuentra desactivada. Contacta a soporte.',
                'code' => 'USER_INACTIVE',
            ], 403);
        }

        Cache::forget($rateKey);

        $safeUser = $result['user'];
        unset($safeUser['password_hash']);

        $token = $this->jwt->issueUserToken($safeUser);

        $this->audit->record($request, 'auth.login', 'user', $safeUser['id'], 'success', $safeUser['id']);

        return response()->json([
            'token' => $token,
            'user' => $safeUser,
            'driver_profile' => $result['driver_profile'],
            'vehicle' => $result['vehicle'],
        ], 200);
    }

    /**
     * CU-02: Consultar perfil del usuario autenticado.
     */
    public function me(Request $request): JsonResponse
    {
        $claims = $request->attributes->get('jwt_user');
        $userId = (string) ($claims['sub'] ?? '');

        $data = DB::transaction(function () use ($userId) {
            $user = DB::selectOne(
                'SELECT id, email, full_name, phone, role, avatar_url, is_active, created_at
                 FROM users
                 WHERE id = ?
                 LIMIT 1',
                [$userId]
            );

            if (! $user) {
                return null;
            }

            $driverProfile = null;
            $vehicle = null;
            if ($user->role === 'driver') {
                $driverProfile = DB::selectOne(
                    'SELECT id, license_number, approval_status, is_online, rating_avg, rating_count, approved_at
                     FROM driver_profiles
                     WHERE user_id = ?
                     LIMIT 1',
                    [$userId]
                );
                if ($driverProfile) {
                    $vehicle = DB::selectOne(
                        'SELECT id, plate, brand, model, year, color, category, seats, is_active
                         FROM vehicles
                         WHERE driver_profile_id = ?
                         ORDER BY created_at DESC
                         LIMIT 1',
                        [$driverProfile->id]
                    );
                }
            }

            return [
                'user' => (array) $user,
                'driver_profile' => $driverProfile ? (array) $driverProfile : null,
                'vehicle' => $vehicle ? (array) $vehicle : null,
            ];
        });

        if (! $data) {
            return response()->json(['error' => 'Usuario no encontrado', 'code' => 'NOT_FOUND'], 404);
        }

        return response()->json($data, 200);
    }

    /**
     * CU-02: Actualizar perfil de usuario (nombre, teléfono, contraseña y avatar base64).
     */
    public function updateMe(Request $request): JsonResponse
    {
        $claims = $request->attributes->get('jwt_user');
        $userId = (string) ($claims['sub'] ?? '');

        $fields = [];
        $values = [];

        if ($request->has('full_name')) {
            $fullName = trim((string) $request->input('full_name', ''));
            if ($fullName !== '') {
                $fields[] = 'full_name = ?';
                $values[] = $fullName;
            }
        }

        if ($request->has('phone')) {
            $phoneRaw = $request->input('phone');
            $cleanPhone = is_string($phoneRaw) && trim($phoneRaw) !== '' ? trim($phoneRaw) : null;
            $fields[] = 'phone = ?';
            $values[] = $cleanPhone;
        }

        if ($request->has('password')) {
            $password = (string) $request->input('password', '');
            if ($password !== '' && mb_strlen($password) < 6) {
                return response()->json(['error' => 'La contraseña debe tener al menos 6 caracteres'], 422);
            }
            if (mb_strlen($password) >= 6) {
                $fields[] = 'password_hash = ?';
                $values[] = password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);
            }
        }

        if ($request->has('avatar_url')) {
            $avatarRaw = $request->input('avatar_url');
            if ($avatarRaw === null || (is_string($avatarRaw) && trim($avatarRaw) === '')) {
                $fields[] = 'avatar_url = ?';
                $values[] = null;
            } else {
                $cleanAvatar = is_string($avatarRaw) ? trim($avatarRaw) : '';
                $validPrefix = preg_match(
                    '/^data:image\/(jpeg|jpg|png|webp|svg\+xml);base64,[A-Za-z0-9+\/=]+$/i',
                    $cleanAvatar
                ) === 1;

                if (! $validPrefix || strlen($cleanAvatar) > 220000) {
                    return response()->json([
                        'error' => 'Imagen de perfil inválida o supera el tamaño máximo permitido (150 KB).',
                    ], 422);
                }

                if (str_starts_with(strtolower($cleanAvatar), 'data:image/svg+xml;base64,')) {
                    $b64Part = explode(',', $cleanAvatar, 2)[1] ?? '';
                    $decoded = base64_decode($b64Part, true) ?: '';
                    if (preg_match('/<script|\bon[a-z]+\s*=|javascript:/i', $decoded) === 1) {
                        return response()->json(['error' => 'Contenido SVG no permitido.'], 422);
                    }
                }

                $fields[] = 'avatar_url = ?';
                $values[] = $cleanAvatar;
            }
        }

        if ($fields === []) {
            return response()->json(['error' => 'No se enviaron campos válidos para actualizar'], 422);
        }

        $fields[] = 'updated_at = NOW()';
        $values[] = $userId;

        $updated = DB::transaction(function () use ($fields, $values) {
            $sql = 'UPDATE users SET ' . implode(', ', $fields) . '
                    WHERE id = ?
                    RETURNING id, email, full_name, phone, role, avatar_url, is_active, updated_at';

            return DB::selectOne($sql, $values);
        });

        if (! $updated) {
            return response()->json(['error' => 'Usuario no encontrado'], 404);
        }

        $this->audit->record($request, 'auth.profile.updated', 'user', $userId, 'success', $userId);

        return response()->json(['user' => (array) $updated], 200);
    }

    /**
     * Emisión de socket-token efímero para WebSockets en api-node (:3001).
     */
    public function socketToken(Request $request): JsonResponse
    {
        $claims = $request->attributes->get('jwt_user');

        return response()->json($this->jwt->issueSocketToken($claims), 200);
    }

    /**
     * Cierre de sesión stateless + registro de auditoría.
     */
    public function logout(Request $request): JsonResponse
    {
        $claims = $request->attributes->get('jwt_user');
        $userId = $claims['sub'] ?? null;

        $this->audit->record($request, 'auth.logout', 'user', (string) ($userId ?? 'unknown'), 'success', $userId);

        return response()->json(['message' => 'Sesión cerrada.'], 200);
    }

    /**
     * Paso 1 recuperación de clave (0c): genera código OTP de 6 dígitos y lo guarda en caché (10 min).
     */
    public function forgotPassword(Request $request): JsonResponse
    {
        $rawEmail = trim((string) $request->input('email', ''));
        if ($rawEmail === '' || filter_var($rawEmail, FILTER_VALIDATE_EMAIL) === false) {
            return response()->json(['error' => 'Ingresa un correo electrónico válido.'], 422);
        }

        $email = mb_strtolower($rawEmail);
        $user = DB::selectOne(
            'SELECT id, email, is_active FROM users WHERE email = ? AND is_active = TRUE LIMIT 1',
            [$email]
        );

        if (! $user) {
            return response()->json(['error' => 'No encontramos una cuenta activa con ese correo.'], 404);
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $cacheKey = 'tripeago:pwd_reset:' . sha1($email);

        Cache::put($cacheKey, [
            'code' => $code,
            'user_id' => $user->id,
            'attempts' => 0,
        ], now()->addMinutes(10));

        $this->audit->record($request, 'auth.forgot_password', 'user', (string) $user->id, 'success', (string) $user->id);

        return response()->json([
            'message' => 'Código de verificación generado.',
            'email' => $email,
            'expires_in_seconds' => 600,
            'demo_code' => $code,
        ], 200);
    }

    /**
     * Paso 2 recuperación de clave (0d): valida el código OTP de 6 dígitos y emite reset_token efímero.
     */
    public function verifyResetCode(Request $request): JsonResponse
    {
        $rawEmail = trim((string) $request->input('email', ''));
        $code = preg_replace('/\D+/', '', (string) $request->input('code', ''));

        if ($rawEmail === '' || filter_var($rawEmail, FILTER_VALIDATE_EMAIL) === false || strlen($code) !== 6) {
            return response()->json(['error' => 'Ingresa un correo válido y el código de 6 dígitos.'], 422);
        }

        $email = mb_strtolower($rawEmail);
        $cacheKey = 'tripeago:pwd_reset:' . sha1($email);
        $entry = Cache::get($cacheKey);

        if (! is_array($entry) || empty($entry['code']) || empty($entry['user_id'])) {
            return response()->json(['error' => 'El código expiró o no existe. Solicita uno nuevo.'], 422);
        }

        $attempts = (int) ($entry['attempts'] ?? 0);
        if ($attempts >= 5) {
            Cache::forget($cacheKey);
            return response()->json(['error' => 'Demasiados intentos fallidos. Solicita un nuevo código.'], 422);
        }

        if (! hash_equals((string) $entry['code'], $code)) {
            $entry['attempts'] = $attempts + 1;
            Cache::put($cacheKey, $entry, now()->addMinutes(10));
            return response()->json(['error' => 'Código de verificación incorrecto.'], 422);
        }

        $resetToken = bin2hex(random_bytes(24));
        $tokenKey = 'tripeago:pwd_reset_token:' . sha1($email);
        Cache::put($tokenKey, [
            'token' => $resetToken,
            'user_id' => $entry['user_id'],
        ], now()->addMinutes(10));
        Cache::forget($cacheKey);

        return response()->json([
            'verified' => true,
            'email' => $email,
            'reset_token' => $resetToken,
        ], 200);
    }

    /**
     * Paso 3 recuperación de clave (0e): actualiza password_hash con reset_token validado.
     */
    public function resetPassword(Request $request): JsonResponse
    {
        $rawEmail = trim((string) $request->input('email', ''));
        $resetToken = trim((string) $request->input('reset_token', ''));
        $password = (string) $request->input('password', '');
        $confirmation = (string) $request->input('password_confirmation', '');

        if ($rawEmail === '' || filter_var($rawEmail, FILTER_VALIDATE_EMAIL) === false || $resetToken === '') {
            return response()->json(['error' => 'La sesión de recuperación es inválida. Solicita un nuevo código.'], 422);
        }
        if (mb_strlen($password) < 8) {
            return response()->json(['error' => 'La nueva contraseña debe tener al menos 8 caracteres.'], 422);
        }
        if ($password !== $confirmation) {
            return response()->json(['error' => 'Las contraseñas no coinciden.'], 422);
        }

        $email = mb_strtolower($rawEmail);
        $tokenKey = 'tripeago:pwd_reset_token:' . sha1($email);
        $entry = Cache::get($tokenKey);

        if (! is_array($entry) || empty($entry['token']) || empty($entry['user_id']) || ! hash_equals((string) $entry['token'], $resetToken)) {
            return response()->json(['error' => 'La sesión de cambio de contraseña expiró. Solicita un nuevo código.'], 422);
        }

        $passwordHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);

        DB::transaction(function () use ($passwordHash, $entry) {
            DB::update(
                'UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?',
                [$passwordHash, $entry['user_id']]
            );
        });

        Cache::forget($tokenKey);
        Cache::forget('tripeago:pwd_reset:' . sha1($email));
        Cache::forget('tripeago:login_attempts:' . sha1($email));

        $this->audit->record($request, 'auth.reset_password', 'user', (string) $entry['user_id'], 'success', (string) $entry['user_id']);

        return response()->json(['message' => '¡Contraseña actualizada al pelo!'], 200);
    }
}
