<?php

namespace PiShift\Chebeka;

use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\TransferException;
use PiShift\Chebeka\Exceptions\ApiConnectionException;
use PiShift\Chebeka\Exceptions\ApiErrorException;
use Psr\Http\Message\ResponseInterface;

/**
 * Sends requests to the API and turns answers into arrays or exceptions.
 *
 * Every POST carries an Idempotency-Key (yours, or a random one), and the
 * same key is sent on every retry, so a retry never pays twice. It retries
 * network failures, 429 and "idempotency key in use", with backoff; and 5xx
 * for reads only, since a POST answered 5xx may already have created something.
 *
 * @internal
 */
final class Requestor
{
    private ClientInterface $http;

    /** @var callable(float): void */
    private $sleep;

    /**
     * @param  callable(float): void|null  $sleep  seconds to wait before a retry (tests pass a no-op)
     */
    public function __construct(
        private readonly string $apiKey,
        private readonly string $baseUrl,
        private readonly int $maxRetries,
        float $timeout,
        ?ClientInterface $http = null,
        ?callable $sleep = null,
    ) {
        $this->http = $http ?? new Client(['timeout' => $timeout, 'connect_timeout' => min(10.0, $timeout)]);
        $this->sleep = $sleep ?? static fn (float $seconds) => usleep((int) ($seconds * 1_000_000));
    }

    /**
     * @param  array<string, mixed>  $params  query for GET, JSON body for POST
     * @return array<string, mixed>
     */
    public function request(string $method, string $path, array $params = [], ?string $idempotencyKey = null): array
    {
        $method = strtoupper($method);
        $url = rtrim($this->baseUrl, '/').'/'.ltrim($path, '/');
        $headers = [
            'Authorization' => 'Bearer '.$this->apiKey,
            'Accept' => 'application/json',
            'User-Agent' => 'chebeka-laravel/'.Chebeka::VERSION.' PHP/'.PHP_VERSION,
        ];
        $options = ['http_errors' => false, 'allow_redirects' => false];

        if ($method === 'POST') {
            $headers['Idempotency-Key'] = $idempotencyKey ?? self::uuid();
            $headers['Content-Type'] = 'application/json';
            $options['body'] = json_encode($params === [] ? new \stdClass : $params, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        } elseif ($params !== []) {
            $url .= '?'.http_build_query($params, '', '&', PHP_QUERY_RFC3986);
        }

        $options['headers'] = $headers;

        for ($attempt = 0; ; $attempt++) {
            try {
                $response = $this->http->request($method, $url, $options);
            } catch (TransferException|GuzzleException $exception) {
                if ($attempt < $this->maxRetries) {
                    ($this->sleep)($this->backoff($attempt, null));

                    continue;
                }

                throw new ApiConnectionException(
                    "Could not reach Chebeka ({$exception->getMessage()}). ".($method === 'POST'
                        ? 'The request may have gone through: retry it with the same idempotency key.'
                        : 'Check your connection and retry.'),
                    0,
                    $exception,
                );
            }

            if ($this->shouldRetry($method, $response) && $attempt < $this->maxRetries) {
                ($this->sleep)($this->backoff($attempt, $response));

                continue;
            }

            return $this->interpret($response);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function interpret(ResponseInterface $response): array
    {
        $status = $response->getStatusCode();
        $requestId = $response->getHeaderLine('Request-Id') ?: null;
        $body = (string) $response->getBody();

        try {
            $data = $body === '' ? [] : json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            $data = null;
        }

        if ($status >= 200 && $status < 300 && is_array($data)) {
            /** @var array<string, mixed> $data */
            return $data;
        }

        $error = is_array($data) && is_array($data['error'] ?? null) ? $data['error'] : [
            'type' => 'api_error',
            'code' => 'invalid_response',
            'message' => "Chebeka answered {$status} with an unexpected body.",
        ];

        /** @var array<string, mixed> $error */
        throw ApiErrorException::fromResponse($status, $error, $requestId);
    }

    private function shouldRetry(string $method, ResponseInterface $response): bool
    {
        $status = $response->getStatusCode();

        if ($status === 429) {
            return true;
        }

        // A POST that failed with 5xx may have created something before failing, and
        // the API does not keep idempotency keys of 5xx answers: retrying could create
        // a second payment. Reads are always safe to retry.
        if ($status >= 500) {
            return $method === 'GET';
        }

        // The first request with this key is still running: wait for its answer.
        return $status === 409 && str_contains((string) $response->getBody(), 'idempotency_key_in_use');
    }

    /**
     * Seconds before the next try: Retry-After when given, else 0.5s, 1s, 2s... up to 8s, with jitter.
     */
    private function backoff(int $attempt, ?ResponseInterface $response): float
    {
        $retryAfter = $response?->getHeaderLine('Retry-After');

        if ($retryAfter !== null && is_numeric($retryAfter)) {
            return min(30.0, max(0.0, (float) $retryAfter));
        }

        $delay = min(8.0, 0.5 * (2 ** $attempt));

        return $delay * (0.75 + mt_rand() / mt_getrandmax() * 0.5);
    }

    private static function uuid(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0F) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3F) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }
}
