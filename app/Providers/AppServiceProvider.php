<?php

namespace App\Providers;

use App\Services\AI\AiClientInterface;
use App\Services\AI\AiClientService;
use App\Services\AI\AiConfigurationService;
use App\Services\AI\EmbeddingClientInterface;
use App\Services\AI\OpenAiEmbeddingClient;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(AiConfigurationService::class);
        $this->app->bind(AiClientInterface::class, AiClientService::class);
        $this->app->bind(EmbeddingClientInterface::class, OpenAiEmbeddingClient::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->environment('production') || request()->server('HTTP_X_FORWARDED_PROTO') === 'https') {
            URL::forceScheme('https');
        }

        Gate::before(function ($user, string $ability) {
            try {
                return $user->hasPermissionTo('manage everything') ? true : null;
            } catch (Throwable) {
                return null;
            }
        });
    }
}
