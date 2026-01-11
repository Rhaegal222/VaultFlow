<?php

namespace App\Providers;

use App\Contracts\AIProviderInterface;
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

        // AI Provider: Use OpenAI in production, Ollama locally
        $this->app->bind(AIProviderInterface::class, function ($app) {
            if (config('services.openai.api_key')) {
                return new OpenAIProvider();
            }
            return new OllamaProvider();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
