<?php

use App\Http\Controllers\ConvertCurrencyController;
use Illuminate\Support\Facades\Route;

Route::get('/convert', ConvertCurrencyController::class)
    ->name('currency.convert');
