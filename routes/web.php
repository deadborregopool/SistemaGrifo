<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\FacturacionController;

Route::get('/facturar', [FacturacionController::class, 'emitir']);
Route::get('/', function () {
    return view('welcome');
});
