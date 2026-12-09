<?php

use App\Http\Controllers\CheckoutSuccessController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/admin', function () {
    return view('admin');
});

// Control horario móvil para empleados
Route::get('/fichar', function (Request $request) {
    $punto = $request->query('punto');
    $puntoValido = in_array($punto, ['tienda', 'taller'], true) ? $punto : '';

    return view('fichajes.index', [
        'puntoQr' => $puntoValido,
    ]);
})->name('fichar.index');

// Páginas legales
Route::view('/aviso-legal', 'legal.aviso-legal');
Route::view('/privacidad', 'legal.privacidad');
Route::view('/cookies', 'legal.cookies');
Route::view('/terminos', 'legal.terminos');

// Confirmación de pago (vuelta desde Stripe)
Route::get('/checkout/exito', [CheckoutSuccessController::class, 'show'])->name('checkout.success');
