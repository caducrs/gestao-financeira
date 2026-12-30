<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::view('entrar', 'auth.login')->name('login');
    Route::view('cadastro', 'auth.register')->name('register');

    Route::middleware('throttle:auth')->group(function () {
        Route::post('entrar', [AuthController::class, 'login']);
        Route::post('cadastro', [AuthController::class, 'register']);
        Route::post('demo', [AuthController::class, 'demo'])->name('demo');
    });
});

Route::middleware('auth')->group(function () {
    Route::post('sair', [AuthController::class, 'logout'])->name('logout');
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::controller(TransactionController::class)->group(function () {
        Route::get('lancamentos', 'index')->name('transactions.index');
        Route::post('lancamentos', 'store')->name('transactions.store');
        Route::patch('lancamentos/{transaction}/pago', 'pay')->name('transactions.pay');
        Route::delete('lancamentos/{transaction}', 'destroy')->name('transactions.destroy');
        Route::post('transferencias', 'transfer')->name('transfers.store');
    });

    Route::controller(SettingsController::class)->prefix('planejamento')->group(function () {
        Route::get('/', 'index')->name('settings');
        Route::post('contas', 'account')->name('accounts.store');
        Route::post('categorias', 'category')->name('categories.store');
        Route::post('orcamentos', 'budget')->name('budgets.store');
        Route::post('recorrencias', 'recurrence')->name('recurrences.store');
        Route::patch('recorrencias/{recurrence}/encerrar', 'stop')->name('recurrences.stop');
        Route::post('importar', 'import')->name('import');
    });
});
