<?php

namespace PiShift\Chebeka\Laravel\Tests;

use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected const WEBHOOK_SECRET = 'whsec_test_secret';

    protected function defineEnvironment($app): void
    {
        $app['config']->set('chebeka.secret_key', 'sk_test_abc123');
        $app['config']->set('chebeka.base_url', 'https://pay.example.test');
        $app['config']->set('chebeka.webhook.secret', self::WEBHOOK_SECRET);
    }

    /**
     * The provider the way Laravel finds it: from this package's composer.json "extra.laravel".
     *
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        $manifest = json_decode((string) file_get_contents(__DIR__.'/../composer.json'), true);

        return $manifest['extra']['laravel']['providers'];
    }

    /**
     * @return array<string, class-string>
     */
    protected function getPackageAliases($app): array
    {
        $manifest = json_decode((string) file_get_contents(__DIR__.'/../composer.json'), true);

        return $manifest['extra']['laravel']['aliases'];
    }
}
