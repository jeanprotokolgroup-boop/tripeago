<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Support\AuditLogger;

class UsersController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'users' => User::query()->orderBy('id')->get()
                ->map(fn (User $user): array => UserResource::make($user)->resolve())
                ->all(),
        ]);
    }

    public function show(string $id): JsonResponse
    {
        $user = $this->findUser($id);

        if ($user instanceof JsonResponse) {
            return $user;
        }

        return response()->json(['user' => UserResource::make($user)->resolve()]);
    }

    public function store(Request $request, AuditLogger $audit): JsonResponse
    {
        if (! $request->user()->hasPermission('users.manage')) {
            return $this->forbidden();
        }

        $input = $this->normalizedInput($request->all());
        $validator = Validator::make($input, [
            'name' => ['required', 'string', 'min:1', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:254', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:200'],
            'is_admin' => ['sometimes', 'boolean'],
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator->errors()->toArray());
        }

        $user = User::create([
            'name' => trim($input['name']),
            'email' => $input['email'],
            'password_hash' => Hash::make($input['password']),
            'is_admin' => (bool) ($input['is_admin'] ?? false),
            'created_at' => now(),
        ]);

        $audit->record($request, 'user.created', 'user', $user->id);

        return response()->json(['user' => UserResource::make($user)->resolve()], 201);
    }

    public function update(Request $request, string $id, AuditLogger $audit): JsonResponse
    {
        $user = $this->findUser($id);

        if ($user instanceof JsonResponse) {
            return $user;
        }

        $currentUser = $request->user();
        $isAdmin = $currentUser->hasPermission('users.manage');

        if (! $isAdmin && (int) $currentUser->id !== (int) $user->id) {
            return $this->forbidden();
        }

        $input = $this->normalizedInput($request->all());
        $rules = [
            'name' => ['sometimes', 'required', 'string', 'min:1', 'max:120'],
            'email' => ['sometimes', 'required', 'string', 'email', 'max:254', 'unique:users,email,'.$user->id],
            'password' => ['sometimes', 'nullable', 'string', 'min:8', 'max:200'],
        ];

        if ($isAdmin) {
            $rules['is_admin'] = ['sometimes', 'boolean'];
        } elseif (array_key_exists('is_admin', $input)) {
            return $this->forbidden();
        }

        $validator = Validator::make($input, $rules);

        if ($validator->fails()) {
            return $this->validationError($validator->errors()->toArray());
        }

        $data = $validator->validated();
        if (
            $user->is_admin
            && in_array($data['is_admin'] ?? true, [false, 0, '0'], true)
            && User::query()->where('is_admin', true)->count() === 1
        ) {
            return ApiResponse::error(
                'LAST_ADMIN',
                'No se puede quitar el rol del último administrador.',
                409,
            );
        }

        unset($data['password']);

        if (is_string($input['password'] ?? null) && $input['password'] !== '') {
            $user->password_hash = Hash::make($input['password']);
        }

        $user->fill($data)->save();
        $audit->record($request, 'user.updated', 'user', $user->id);

        return response()->json(['user' => UserResource::make($user->fresh())->resolve()]);
    }

    public function destroy(Request $request, string $id, AuditLogger $audit): JsonResponse
    {
        $user = $this->findUser($id);

        if ($user instanceof JsonResponse) {
            return $user;
        }

        $currentUser = $request->user();

        if (! $currentUser->hasPermission('users.manage') && (int) $currentUser->id !== (int) $user->id) {
            return $this->forbidden();
        }

        if ($user->isAdministrator() && User::query()->where('is_admin', true)->orWhereHas('roles', fn ($query) => $query->where('name', 'admin'))->count() <= 1) {
            return ApiResponse::error(
                'LAST_ADMIN',
                'No se puede eliminar al último administrador.',
                409,
            );
        }

        $audit->record($request, 'user.deleted', 'user', $user->id);
        $user->tokens()->delete();
        $user->delete();

        return response()->json([
            'message' => 'Usuario eliminado correctamente.',
            'id' => (int) $id,
        ]);
    }

    private function findUser(string $id): User|JsonResponse
    {
        if (! ctype_digit($id) || (int) $id < 1) {
            return ApiResponse::error(
                'INVALID_USER_ID',
                'El identificador de usuario no es válido.',
                400,
            );
        }

        $user = User::query()->find((int) $id);

        return $user ?? ApiResponse::error(
            'USER_NOT_FOUND',
            'El usuario no existe.',
            404,
        );
    }

    private function normalizedInput(array $input): array
    {
        if (is_string($input['email'] ?? null)) {
            $input['email'] = strtolower(trim($input['email']));
        }

        if (is_string($input['name'] ?? null)) {
            $input['name'] = trim($input['name']);
        }

        return $input;
    }

    private function validationError(array $errors): JsonResponse
    {
        return ApiResponse::error(
            'VALIDATION_ERROR',
            'Revisa los datos del usuario.',
            422,
            $errors,
        );
    }

    private function forbidden(): JsonResponse
    {
        return ApiResponse::error(
            'FORBIDDEN',
            'No tienes permiso para realizar esta acción.',
            403,
        );
    }
}
