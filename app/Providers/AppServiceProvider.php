<?php

namespace App\Providers;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->app->bind(
            'platform',
            fn (): ?User => User::query()->where('role', '=', UserRole::Platform->value)->first()
        );

        $this->app->bind(
            'tax',
            fn (): ?User => User::query()->where('role', '=', UserRole::Tax->value)->first()
        );
    }
}
