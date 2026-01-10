<?php

namespace App\Providers;

use App\Contracts\NotificationProviderInterface;
use App\Services\Notifications\FcmHttpProvider;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(NotificationProviderInterface::class, FcmHttpProvider::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
