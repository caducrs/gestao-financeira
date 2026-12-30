<?php

use App\Http\Controllers\ApiController;
use Illuminate\Support\Facades\Route;

Route::post('tokens', [ApiController::class, 'token'])->middleware('throttle:auth');

Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {
    Route::get('transactions', [ApiController::class, 'index']);
    Route::post('transactions', [ApiController::class, 'store']);
    Route::get('summary', [ApiController::class, 'summary']);
});
