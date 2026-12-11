<?php

namespace App\Providers;

use App\Services\AI\AIServiceInterface;
use App\Services\AI\AIProviderService;
use Illuminate\Support\ServiceProvider;

class AIServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(AIServiceInterface::class, function ($app) {
            return new AIProviderService();
        });
    }

    public function boot(): void
    {
        //
    }
}
