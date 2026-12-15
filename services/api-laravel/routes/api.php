<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\GovernanceController;
use App\Http\Controllers\Api\UsersController;
use Illuminate\Support\Facades\Route;

Route::middleware(['request.id', 'throttle:api-global'])->group(function () {
    Route::get('/health', \App\Http\Controllers\Api\HealthController::class);

    Route::post('/auth/register', [AuthController::class, 'register'])->middleware('throttle:60,1');
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:60,1');
    Route::post('/auth/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:20,1');
    Route::post('/auth/verify-reset-code', [AuthController::class, 'verifyResetCode'])->middleware('throttle:30,1');
    Route::post('/auth/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:20,1');

    Route::middleware('tripeago.jwt')->group(function () {
        Route::get('/auth/session', [AuthController::class, 'sessionStatus']);
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::patch('/auth/me', [AuthController::class, 'updateMe']);
        Route::post('/auth/socket-token', [AuthController::class, 'socketToken']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);
    });

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/users', [UsersController::class, 'index']);
        Route::post('/users', [UsersController::class, 'store']);
        Route::get('/users/{id}', [UsersController::class, 'show'])->whereNumber('id');
        Route::put('/users/{id}', [UsersController::class, 'update'])->whereNumber('id');
        Route::patch('/users/{id}', [UsersController::class, 'update'])->whereNumber('id');
        Route::delete('/users/{id}', [UsersController::class, 'destroy'])->whereNumber('id');

        Route::get('/policies/current', [GovernanceController::class, 'currentPolicy']);
        Route::post('/policies/current/accept', [GovernanceController::class, 'acceptPolicy']);
        Route::get('/admin/roles', [GovernanceController::class, 'roles']);
        Route::post('/admin/roles', [GovernanceController::class, 'createRole']);
        Route::put('/admin/roles/{roleId}', [GovernanceController::class, 'updateRole'])->whereNumber('roleId');
        Route::delete('/admin/roles/{roleId}', [GovernanceController::class, 'deleteRole'])->whereNumber('roleId');
        Route::post('/admin/permissions', [GovernanceController::class, 'createPermission']);
        Route::put('/admin/permissions/{permissionId}', [GovernanceController::class, 'updatePermission'])->whereNumber('permissionId');
        Route::delete('/admin/permissions/{permissionId}', [GovernanceController::class, 'deletePermission'])->whereNumber('permissionId');
        Route::put('/admin/roles/{roleId}/permissions', [GovernanceController::class, 'setRolePermissions'])->whereNumber('roleId');
        Route::put('/admin/users/{userId}/roles', [GovernanceController::class, 'assignRoles'])->whereNumber('userId');
        Route::post('/admin/policies', [GovernanceController::class, 'publishPolicy']);
        Route::get('/admin/audit-events', [GovernanceController::class, 'auditEvents']);
    });
});
