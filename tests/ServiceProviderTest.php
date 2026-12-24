<?php

namespace PiShift\Chebeka\Laravel\Tests;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use PiShift\Chebeka\Chebeka;
use PiShift\Chebeka\Laravel\ChebekaServiceProvider;
use PiShift\Chebeka\Laravel\Facades\Chebeka as ChebekaFacade;
use PiShift\Chebeka\Services\CheckoutSessionService;
use RuntimeException;

final class ServiceProviderTest extends TestCase
{
    public function test_composer_json_declares_the_provider_and_facade_for_auto_discovery(): void
    {
        $manifest = json_decode((string) file_get_contents(__DIR__.'/../composer.json'), true);

        $this->assertSame([ChebekaServiceProvider::class], $manifest['extra']['laravel']['providers']);
        $this->assertSame(ChebekaFacade::class, $manifest['extra']['laravel']['aliases']['Chebeka']);
        $this->assertTrue($this->app->providerIsLoaded(ChebekaServiceProvider::class));
    }

    public function test_it_merges_default_config(): void
    {
        $this->assertSame('chebeka/webhook', config('chebeka.webhook.path'));
        $this->assertSame(300, config('chebeka.webhook.tolerance'));
        $this->assertSame(2, config('chebeka.max_retries'));
    }

    public function test_it_publishes_the_config_file(): void
    {
        $target = config_path('chebeka.php');
        File::delete($target);

        Artisan::call('vendor:publish', ['--tag' => 'chebeka-config']);

        $this->assertFileExists($target);
        $this->assertStringContainsString("env('CHEBEKA_SECRET')", (string) file_get_contents($target));

        File::delete($target);
    }

    public function test_the_client_is_a_configured_singleton(): void
    {
        $client = $this->app->make(Chebeka::class);

        $this->assertSame($client, $this->app->make(Chebeka::class));
        $this->assertSame($client, $this->app->make('chebeka'));
    }

    public function test_the_facade_reaches_the_client(): void
    {
        $this->assertInstanceOf(CheckoutSessionService::class, ChebekaFacade::checkoutSessions());
        $this->assertInstanceOf(CheckoutSessionService::class, \Chebeka::checkoutSessions());
    }

    public function test_a_missing_key_says_where_to_set_it(): void
    {
        config()->set('chebeka.secret_key', null);
        $this->app->forgetInstance(Chebeka::class);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('CHEBEKA_SECRET');

        $this->app->make(Chebeka::class);
    }

    public function test_it_registers_the_webhook_route_outside_the_web_group(): void
    {
        $route = Route::getRoutes()->getByName('chebeka.webhook');

        $this->assertNotNull($route);
        $this->assertSame('chebeka/webhook', $route->uri());
        $this->assertSame(['POST'], $route->methods());
        $this->assertNotContains('web', $route->gatherMiddleware());
    }
}
