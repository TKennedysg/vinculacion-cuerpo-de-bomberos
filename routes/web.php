<?php

use App\Http\Controllers\ContribuyenteController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/contribuyentes/{contribuyente}/ficha', [ContribuyenteController::class, 'ficha'])
        ->name('contribuyentes.ficha');
});
