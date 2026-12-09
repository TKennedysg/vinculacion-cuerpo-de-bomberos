<?php

use App\Http\Controllers\ComprobantePdfController;
use App\Http\Controllers\ContribuyenteController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/login', fn () => redirect()->route('filament.admin.auth.login'))
    ->name('login');

Route::middleware('auth')->group(function (): void {
    Route::get('/contribuyentes/{contribuyente}/ficha', [ContribuyenteController::class, 'ficha'])
        ->name('contribuyentes.ficha');

    Route::get('/comprobantes/{comprobante}/pdf', ComprobantePdfController::class)
        ->name('comprobantes.pdf');
});
