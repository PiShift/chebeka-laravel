<?php

namespace PiShift\Chebeka\Laravel\Tests;

use Illuminate\Support\Facades\Route;

final class RouteDisabledTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $app['config']->set('chebeka.webhook.path', false);
    }

    public function test_the_webhook_route_can_be_turned_off(): void
    {
        $this->assertNull(Route::getRoutes()->getByName('chebeka.webhook'));
    }
}
