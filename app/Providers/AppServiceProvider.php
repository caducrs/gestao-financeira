<?php

namespace App\Providers;

use App\Models\Account;
use App\Models\Budget;
use App\Models\Recurrence;
use App\Models\Transaction;
use App\Policies\OwnerPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Fora de produção, N+1 e atributo inexistente viram erro.
        Model::shouldBeStrict(! $this->app->isProduction());

        foreach ([Account::class, Budget::class, Recurrence::class, Transaction::class] as $model) {
            Gate::policy($model, OwnerPolicy::class);
        }

        RateLimiter::for('auth', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
    }
}
