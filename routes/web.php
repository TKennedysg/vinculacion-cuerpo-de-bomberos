<?php

use App\Http\Controllers\ComprobantePdfController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/login', fn () => redirect()->route('filament.admin.auth.login'))
    ->name('login');

Route::get('/comprobantes/{comprobante}/pdf', ComprobantePdfController::class)
    ->middleware('auth')
    ->name('comprobantes.pdf');
