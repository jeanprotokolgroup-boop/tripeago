<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DemoController;
use App\Http\Controllers\DriverController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\TripController;
use Illuminate\Support\Facades\Route;

// Healthcheck ligero (sin BD ni Redis)
Route::get('/health', fn () => response()->json([
    'service' => 'tripeago-web-laravel',
    'status' => 'ok',
    'php' => PHP_VERSION,
    'timestamp' => now()->toIso8601String(),
]));

// Centro de Demo y Pruebas Web (acceso rápido 1 clic por rol)
Route::get('/demo', [DemoController::class, 'index'])->name('demo.index');
Route::post('/demo/quick-login', [DemoController::class, 'quickLogin'])->name('demo.quick-login');

// Rutas públicas de autenticación (CU-01)
Route::get('/', fn () => session('jwt') ? redirect()->route('dashboard') : redirect()->route('login'));
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::post('/login/force', [AuthController::class, 'forceLogin'])->name('login.force');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.submit');

// Recuperación de contraseña (pantallas Figma 0c, 0d, 0e)
Route::get('/recuperar-clave', [AuthController::class, 'showForgotPassword'])->name('password.forgot');
Route::post('/recuperar-clave', [AuthController::class, 'sendResetCode'])->name('password.forgot.submit');
Route::get('/verificar-codigo', [AuthController::class, 'showVerifyCode'])->name('password.verify');
Route::post('/verificar-codigo', [AuthController::class, 'verifyResetCode'])->name('password.verify.submit');
Route::post('/verificar-codigo/reenviar', [AuthController::class, 'resendResetCode'])->name('password.verify.resend');
Route::get('/cambiar-clave', [AuthController::class, 'showResetPassword'])->name('password.reset');
Route::post('/cambiar-clave', [AuthController::class, 'resetPassword'])->name('password.reset.submit');

// Documentación legal pública (pantallas Figma 11a, 11b, 11c)
Route::get('/legal/terminos', [LegalController::class, 'terminos'])->name('legal.terminos');
Route::get('/legal/privacidad', [LegalController::class, 'privacidad'])->name('legal.privacidad');
Route::get('/legal/aviso-legal', [LegalController::class, 'avisoLegal'])->name('legal.aviso');

// Rutas protegidas por JwtMiddleware (sesión de servidor)
Route::middleware(['jwt'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::patch('/profile', [AuthController::class, 'updateProfile'])->name('profile.update');

    // Flujo Pasajero (CU-02, CU-03, CU-04, CU-05, CU-06, CU-07, CU-08)
    Route::middleware(['jwt:passenger'])->prefix('passenger')->name('passenger.')->group(function () {
        Route::get('/', [DashboardController::class, 'passenger'])->name('dashboard');
        Route::post('/quote', [TripController::class, 'quote'])->name('quote');
        Route::get('/places/search', [TripController::class, 'searchPlaces'])->name('places.search');
        Route::get('/places/reverse', [TripController::class, 'reversePlace'])->name('places.reverse');
        Route::post('/trips', [TripController::class, 'store'])->name('trips.store');
        Route::get('/trips/{id}', [TripController::class, 'show'])->name('trips.show');
        Route::post('/trips/{id}/cancel', [TripController::class, 'cancel'])->name('trips.cancel');
        Route::patch('/trips/{id}/route', [TripController::class, 'updateRoute'])->name('trips.route.update');
        Route::post('/trips/{id}/payment-method', [TripController::class, 'updatePaymentMethod'])->name('trips.payment-method');
        Route::post('/trips/{id}/rating', [TripController::class, 'rate'])->name('trips.rate');
        Route::get('/trips/{id}/alerta', [TripController::class, 'showAlert'])->name('trips.alert');
        Route::post('/trips/{id}/alerta', [TripController::class, 'submitAlert'])->name('trips.alert.submit');
        Route::get('/history', [TripController::class, 'history'])->name('history');
    });

    // Flujo Conductor (CU-09, CU-10, CU-11, CU-12, CU-13 + pantallas Figma 9, 9b, 9c)
    Route::middleware(['jwt:driver'])->prefix('driver')->name('driver.')->group(function () {
        Route::get('/', [DriverController::class, 'dashboard'])->name('dashboard');
        Route::get('/datos', [DriverController::class, 'data'])->name('data');
        Route::get('/billetera', [DriverController::class, 'wallet'])->name('wallet');
        Route::post('/billetera', [DriverController::class, 'saveWallet'])->name('wallet.save');
        Route::put('/vehicle', [DriverController::class, 'saveVehicle'])->name('vehicle.save');
        Route::patch('/availability', [DriverController::class, 'toggleAvailability'])->name('availability.toggle');
        Route::post('/trips/{id}/accept', [DriverController::class, 'acceptTrip'])->name('trips.accept');
        Route::post('/trips/{id}/reject', [DriverController::class, 'rejectTrip'])->name('trips.reject');
        Route::post('/trips/{id}/start', [DriverController::class, 'startTrip'])->name('trips.start');
        Route::post('/trips/{id}/complete', [DriverController::class, 'completeTrip'])->name('trips.complete');
    });

    // Flujo Administrador (CU-14, CU-15, CU-16, CU-17, CU-18 + pantallas Figma 10, 10b–10f)
    Route::middleware(['jwt:admin'])->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
        Route::get('/panas', [AdminController::class, 'panas'])->name('panas');
        Route::get('/conductores', [AdminController::class, 'conductores'])->name('conductores');
        Route::get('/viajes', [AdminController::class, 'viajes'])->name('viajes');
        Route::get('/reportes', [AdminController::class, 'reportes'])->name('reportes');
        Route::get('/administradores', [AdminController::class, 'administradores'])->name('administradores');
        Route::get('/tarifas', [AdminController::class, 'tarifas'])->name('tarifas');
        Route::put('/tarifas', [AdminController::class, 'saveTarifa'])->name('tarifas.save');
        Route::post('/users', [AdminController::class, 'createUser'])->name('users.store');
        Route::patch('/users/{id}/status', [AdminController::class, 'updateUserStatus'])->name('users.status');
        Route::patch('/drivers/{id}/approval', [AdminController::class, 'updateDriverApproval'])->name('drivers.approval');
    });
});
