<?php

use App\Jobs\GenerateMonthlyRecurrences;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('finance:generate {month? : AAAA-MM}', function (?string $month = null) {
    GenerateMonthlyRecurrences::dispatch(($month ?? now()->format('Y-m')).'-01');
    $this->info('Geração enviada para a fila.');
})->purpose('Gera os lançamentos recorrentes do mês');

Artisan::command('finance:prune-demo', function () {
    $count = User::query()->where('is_demo', true)->where('created_at', '<', now()->subDay())->delete();
    $this->info("{$count} contas de demonstração removidas.");
})->purpose('Apaga contas de demonstração com mais de 24h');

// Diário e idempotente: se o servidor estiver fora no dia 1, gera depois.
Schedule::command('finance:generate')->daily();
Schedule::command('finance:prune-demo')->hourly();
