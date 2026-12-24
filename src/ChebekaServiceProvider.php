<?php

namespace PiShift\Chebeka\Laravel;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use PiShift\Chebeka\Chebeka;
use PiShift\Chebeka\Laravel\Http\WebhookController;
use RuntimeException;

class ChebekaServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/chebeka.php', 'chebeka');

        $this->app->singleton(Chebeka::class, function (Application $app): Chebeka {
            /** @var array<string, mixed> $config */
            $config = $app['config']['chebeka'];
            $key = $config['secret_key'] ?? null;

            if (! is_string($key) || $key === '') {
                throw new RuntimeException('Set CHEBEKA_SECRET in .env to your secret key, from the Chebeka dashboard under Developers → API keys.');
            }

            return new Chebeka($key, [
                'base_url' => (string) ($config['base_url'] ?? Chebeka::DEFAULT_BASE_URL),
                'max_retries' => (int) ($config['max_retries'] ?? 2),
                'timeout' => (float) ($config['timeout'] ?? 30),
            ]);
        });

        $this->app->alias(Chebeka::class, 'chebeka');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/chebeka.php' => $this->app->configPath('chebeka.php'),
            ], 'chebeka-config');
        }

        $this->registerWebhookRoute();
    }

    private function registerWebhookRoute(): void
    {
        $path = config('chebeka.webhook.path');

        if (! is_string($path) || $path === '' || in_array(strtolower($path), ['false', 'off', 'null'], true)) {
            return;
        }

        if ($this->app->routesAreCached()) {
            return;
        }

        Route::post($path, WebhookController::class)
            ->middleware((array) config('chebeka.webhook.middleware', []))
            ->name('chebeka.webhook');
    }
}
