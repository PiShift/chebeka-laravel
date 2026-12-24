<?php

namespace PiShift\Chebeka\Tests\Client;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PiShift\Chebeka\Chebeka;
use Psr\Http\Message\RequestInterface;

abstract class TestCase extends \PHPUnit\Framework\TestCase
{
    /** @var list<array{request: RequestInterface}> */
    protected array $history = [];

    /** @var list<float> */
    protected array $sleeps = [];

    /**
     * A client whose requests get these answers, in order.
     *
     * @param  list<Response|\Throwable>  $answers
     */
    protected function client(array $answers, int $maxRetries = 2): Chebeka
    {
        $this->history = [];
        $stack = HandlerStack::create(new MockHandler($answers));
        $stack->push(Middleware::history($this->history));

        return new Chebeka('sk_test_abc123', [
            'base_url' => 'https://pay.example.test',
            'max_retries' => $maxRetries,
            'http_client' => new Client(['handler' => $stack]),
            'sleep' => function (float $seconds): void {
                $this->sleeps[] = $seconds;
            },
        ]);
    }

    /**
     * @param  array<string, mixed>  $body
     * @param  array<string, string>  $headers
     */
    protected static function json(int $status, array $body, array $headers = []): Response
    {
        return new Response($status, ['Content-Type' => 'application/json', ...$headers], (string) json_encode($body));
    }

    protected function request(int $index = 0): RequestInterface
    {
        return $this->history[$index]['request'];
    }

    /**
     * @return array<string, mixed>
     */
    protected function body(int $index = 0): array
    {
        return json_decode((string) $this->request($index)->getBody(), true);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected static function payment(array $overrides = []): array
    {
        return [
            'id' => 'pay_3Nw7Yk1qPz9LmX4cRv2TbH8d',
            'object' => 'payment',
            'amount' => 2500,
            'currency' => 'MRU',
            'status' => 'pending',
            'wallet' => 'sedad',
            'reference' => 'CMD-1043',
            'description' => null,
            'customer' => 'cus_Lq4Xz8Wm2Rk7Tb9Ns3Pd6Hy1',
            'customer_phone' => '+22236123456',
            'wallet_reference' => null,
            'failure_code' => null,
            'failure_message' => null,
            'metadata' => ['order_id' => '1043'],
            'checkout_session' => null,
            'next_action' => [
                'type' => 'pay_code',
                'wallet' => 'sedad',
                'code' => '482915',
                'merchant_code' => null,
                'instructions' => 'Open Sedad and pay code 482915.',
            ],
            'livemode' => false,
            'expires_at' => '2026-11-30T12:30:00Z',
            'paid_at' => null,
            'canceled_at' => null,
            'created_at' => '2026-11-30T12:00:00Z',
            ...$overrides,
        ];
    }
}
