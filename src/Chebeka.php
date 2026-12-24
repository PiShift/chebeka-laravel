<?php

namespace PiShift\Chebeka;

use GuzzleHttp\ClientInterface;
use InvalidArgumentException;
use PiShift\Chebeka\Services\AccountService;
use PiShift\Chebeka\Services\CheckoutSessionService;
use PiShift\Chebeka\Services\CustomerService;
use PiShift\Chebeka\Services\PaymentService;

/**
 * The Chebeka API client.
 *
 *     $chebeka = new Chebeka(getenv('CHEBEKA_SECRET'));
 *     $session = $chebeka->checkoutSessions()->create([...]);
 *
 * The key decides the mode: sk_test_ keys use simulated wallets, sk_live_ keys move real money.
 */
final class Chebeka
{
    public const VERSION = '0.2.0';

    public const DEFAULT_BASE_URL = 'https://chebeka.app';

    private readonly Requestor $requestor;

    private ?PaymentService $payments = null;

    private ?CheckoutSessionService $checkoutSessions = null;

    private ?CustomerService $customers = null;

    private ?AccountService $account = null;

    /**
     * Options:
     * - base_url: the Chebeka address, without /v1 (default https://chebeka.app);
     * - max_retries: retries after a network error, 429 or 5xx (default 2);
     * - timeout: seconds per request (default 30);
     * - http_client: your own Guzzle client.
     *
     * @param  array{base_url?: string, max_retries?: int, timeout?: float, http_client?: ClientInterface, sleep?: callable(float): void}  $options
     */
    public function __construct(#[\SensitiveParameter] string $secretKey, array $options = [])
    {
        if (! preg_match('/^sk_(test|live)_\w+$/', $secretKey)) {
            throw new InvalidArgumentException(str_starts_with($secretKey, 'pk_')
                ? 'This is a publishable key (pk_...). The server API needs a secret key (sk_test_... or sk_live_...).'
                : 'A Chebeka secret key starts with sk_test_ or sk_live_. Find yours in the dashboard under Developers → API keys.');
        }

        $baseUrl = rtrim($options['base_url'] ?? self::DEFAULT_BASE_URL, '/');

        $this->requestor = new Requestor(
            $secretKey,
            str_ends_with($baseUrl, '/v1') ? $baseUrl : $baseUrl.'/v1',
            max(0, $options['max_retries'] ?? 2),
            $options['timeout'] ?? 30.0,
            $options['http_client'] ?? null,
            $options['sleep'] ?? null,
        );
    }

    public function payments(): PaymentService
    {
        return $this->payments ??= new PaymentService($this->requestor);
    }

    public function checkoutSessions(): CheckoutSessionService
    {
        return $this->checkoutSessions ??= new CheckoutSessionService($this->requestor);
    }

    public function customers(): CustomerService
    {
        return $this->customers ??= new CustomerService($this->requestor);
    }

    public function account(): AccountService
    {
        return $this->account ??= new AccountService($this->requestor);
    }
}
