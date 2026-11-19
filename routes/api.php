<?php

declare(strict_types=1);

use App\Http\Controllers\Api\Admin\AuthController;
use App\Http\Controllers\Api\Admin\ControlHorarioAdminController;
use App\Http\Controllers\Api\Admin\EmpleadoAdminController;
use App\Http\Controllers\Api\Admin\PedidoAdminController;
use App\Http\Controllers\Api\Admin\ProductoAdminController;
use App\Http\Controllers\Api\Admin\SolicitudAdminController;
use App\Http\Controllers\Api\CatalogoController;
use App\Http\Controllers\Api\CheckoutController;
use App\Http\Controllers\Api\ContactoController;
use App\Http\Controllers\Api\FichajeApiController;
use App\Http\Controllers\Api\ReservaController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rutas públicas
|--------------------------------------------------------------------------
*/
Route::get('/lavadoras', [CatalogoController::class, 'index']);
Route::get('/lavadoras/{producto}', [CatalogoController::class, 'show'])
    ->whereNumber('producto');

// Rate limiting: los formularios públicos son objetivo habitual de spam/bots.
Route::middleware('throttle:10,1')->group(function (): void {
    Route::post('/contacto', [ContactoController::class, 'store']);
    Route::post('/lavadoras/{id}/reservar', ReservaController::class)
        ->whereNumber('id');
    Route::post('/checkout/comprar', [CheckoutController::class, 'store']);
});

Route::post('/admin/login', [AuthController::class, 'login'])
    ->middleware('throttle:5,1'); // Freno a fuerza bruta.

/*
|--------------------------------------------------------------------------
| Control horario móvil (empleados)
|--------------------------------------------------------------------------
*/
Route::prefix('fichajes')->group(function (): void {
    Route::get('/empleados', [FichajeApiController::class, 'empleados'])
        ->middleware('throttle:30,1');

    Route::middleware('throttle:5,1')->group(function (): void {
        Route::post('/login', [FichajeApiController::class, 'login']);
        Route::post('/biometria/login', [FichajeApiController::class, 'loginBiometria']);
    });

    Route::middleware('throttle:30,1')->group(function (): void {
        Route::get('/estado', [FichajeApiController::class, 'estado']);
        Route::post('/', [FichajeApiController::class, 'store']);
        Route::post('/biometria/registrar', [FichajeApiController::class, 'registrarBiometria']);
        Route::post('/logout', [FichajeApiController::class, 'logout']);
    });
});

/*
|--------------------------------------------------------------------------
| Webhook de Stripe (servidor a servidor)
|--------------------------------------------------------------------------
| Va FUERA del grupo con throttle: no lo invoca un navegador, y Stripe
| reintenta la entrega si no recibe un 2xx. La autenticidad se comprueba
| con la firma HMAC del propio webhook.
*/
Route::post('/webhooks/stripe', \App\Http\Controllers\Api\StripeWebhookController::class);

/*
|--------------------------------------------------------------------------
| Panel de administración (protegido con Sanctum)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->prefix('admin')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout']);

    // Gestión de solicitudes de servicio técnico.
    Route::get('/solicitudes', [SolicitudAdminController::class, 'index']);
    Route::patch('/solicitudes/{solicitud}', [SolicitudAdminController::class, 'update']);

    // Gestión de pedidos cobrados/enviados.
    Route::get('/pedidos', [PedidoAdminController::class, 'index']);
    Route::patch('/pedidos/{pedido}', [PedidoAdminController::class, 'update']);

    // CRUD completo del inventario de lavadoras (index/show/store/update/destroy).
    Route::apiResource('productos', ProductoAdminController::class);

    // Control horario, plantilla de empleados, cuadrante de vacaciones y carteles QR.
    Route::get('/empleados', [EmpleadoAdminController::class, 'index']);
    Route::post('/empleados', [EmpleadoAdminController::class, 'store']);
    Route::patch('/empleados/{empleado}', [EmpleadoAdminController::class, 'update']);

    Route::get('/cuadrante', [ControlHorarioAdminController::class, 'cuadrante']);
    Route::post('/vacaciones', [ControlHorarioAdminController::class, 'storeVacacion']);
    Route::delete('/vacaciones/{vacacion}', [ControlHorarioAdminController::class, 'destroyVacacion']);
    Route::put('/jornadas/{jornada}/corregir', [ControlHorarioAdminController::class, 'corregirJornada']);
    Route::get('/carteles-qr', [ControlHorarioAdminController::class, 'cartelesQr']);
    Route::get('/informes/imprimir', [ControlHorarioAdminController::class, 'informeImprimir']);
    Route::get('/informes/csv', [ControlHorarioAdminController::class, 'informeCsv']);
});
