<?php

namespace PiShift\Chebeka\Tests\Client;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use InvalidArgumentException;
use PiShift\Chebeka\Chebeka;

final class ClientTest extends TestCase
{
    public function test_it_refuses_a_publishable_key(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('publishable key');

        new Chebeka('pk_test_abc');
    }

    public function test_it_refuses_something_that_is_not_a_key(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Chebeka('hello');
    }

    public function test_it_sends_the_key_and_identifies_itself(): void
    {
        $this->client([self::json(200, ['object' => 'account', 'id' => 'acct_1', 'name' => 'Boutique', 'country' => 'MR', 'livemode' => false])])
            ->account()->retrieve();

        $request = $this->request();
        $this->assertSame('GET', $request->getMethod());
        $this->assertSame('https://pay.example.test/v1/account', (string) $request->getUri());
        $this->assertSame('Bearer sk_test_abc123', $request->getHeaderLine('Authorization'));
        $this->assertSame('chebeka-laravel/'.Chebeka::VERSION.' PHP/'.PHP_VERSION, $request->getHeaderLine('User-Agent'));
        $this->assertFalse($request->hasHeader('Idempotency-Key'));
    }

    public function test_it_calls_chebeka_by_default(): void
    {
        $history = [];
        $stack = HandlerStack::create(new MockHandler([
            self::json(200, ['object' => 'account', 'id' => 'acct_1', 'name' => 'Boutique', 'country' => 'MR', 'livemode' => false]),
        ]));
        $stack->push(Middleware::history($history));

        (new Chebeka('sk_test_abc123', ['http_client' => new Client(['handler' => $stack])]))->account()->retrieve();

        $this->assertSame('https://chebeka.app/v1/account', (string) $history[0]['request']->getUri());
    }

    public function test_the_account_says_its_mode(): void
    {
        $account = $this->client([self::json(200, ['object' => 'account', 'id' => 'acct_1', 'name' => 'Boutique Démo', 'country' => 'MR', 'livemode' => false])])
            ->account()->retrieve();

        $this->assertSame('Boutique Démo', $account->name);
        $this->assertFalse($account->livemode);
    }
}
