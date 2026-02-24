<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\LoadController;
use App\Http\Controllers\Api\WalletController;
use App\Http\Controllers\Api\TransactionController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::controller(LoadController::class)
        ->prefix('loads/')
        ->group(function () {
            Route::post('', 'store')->middleware('role:sender');
            Route::get('{load}', 'show')->middleware('role:sender,driver,platform');
            Route::post('{load}/complete', 'complete')->middleware('role:driver');
            Route::get('{load}/transactions', [TransactionController::class, 'index']);
        });

    Route::get('wallet', [WalletController::class, 'show']);
});
