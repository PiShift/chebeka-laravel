<?php

namespace PiShift\Chebeka\Tests\Client;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PiShift\Chebeka\Exceptions\ApiConnectionException;
use PiShift\Chebeka\Exceptions\ApiErrorException;
use PiShift\Chebeka\Exceptions\ApiException;
use PiShift\Chebeka\Exceptions\AuthenticationException;
use PiShift\Chebeka\Exceptions\ChebekaException;
use PiShift\Chebeka\Exceptions\IdempotencyException;
use PiShift\Chebeka\Exceptions\InvalidRequestException;
use PiShift\Chebeka\Exceptions\PermissionException;
use PiShift\Chebeka\Exceptions\RateLimitException;

final class ErrorsAndRetriesTest extends TestCase
{
    private static function error(int $status, string $type, string $code, ?string $param = null): Response
    {
        return self::json($status, ['error' => [
            'type' => $type,
            'code' => $code,
            'message' => "Message for {$code}.",
            'param' => $param,
            'doc_url' => "https://pay.example.test/docs/errors#{$code}",
        ]], ['Request-Id' => 'req_123']);
    }

    /**
     * @return iterable<string, array{Response, class-string<ApiErrorException>}>
     */
    public static function errors(): iterable
    {
        yield 'authentication' => [self::error(401, 'authentication_error', 'api_key_invalid'), AuthenticationException::class];
        yield 'permission' => [self::error(403, 'permission_error', 'account_not_activated'), PermissionException::class];
        yield 'validation' => [self::error(422, 'invalid_request_error', 'parameter_invalid', 'amount'), InvalidRequestException::class];
        yield 'not found' => [self::error(404, 'invalid_request_error', 'resource_missing'), InvalidRequestException::class];
        yield 'idempotency' => [self::error(409, 'invalid_request_error', 'idempotency_key_reused', 'Idempotency-Key'), IdempotencyException::class];
    }

    /**
     * @param  class-string<ApiErrorException>  $class
     */
    #[DataProvider('errors')]
    public function test_each_error_type_has_its_exception(Response $answer, string $class): void
    {
        try {
            $this->client([$answer])->payments()->create(['amount' => 2500]);
            $this->fail('No exception thrown.');
        } catch (ApiErrorException $exception) {
            $this->assertInstanceOf($class, $exception);
            $this->assertInstanceOf(ChebekaException::class, $exception);
            $this->assertSame($answer->getStatusCode(), $exception->httpStatus);
            $this->assertSame("Message for {$exception->errorCode}.", $exception->getMessage());
            $this->assertSame('req_123', $exception->requestId);
            $this->assertStringEndsWith('#'.$exception->errorCode, (string) $exception->docUrl);
        }

        $this->assertCount(1, $this->history, 'Client errors are not retried.');
    }

    public function test_it_names_the_parameter_at_fault(): void
    {
        try {
            $this->client([self::error(422, 'invalid_request_error', 'parameter_invalid', 'amount')])->payments()->create(['amount' => 0]);
        } catch (InvalidRequestException $exception) {
            $this->assertSame('amount', $exception->param);
            $this->assertSame('parameter_invalid', $exception->errorCode);
        }
    }

    public function test_it_retries_a_read_after_a_server_error(): void
    {
        $payment = $this->client([
            self::error(503, 'api_error', 'wallet_not_configured'),
            self::json(200, self::payment()),
        ])->payments()->retrieve('pay_3Nw7Yk1qPz9LmX4cRv2TbH8d');

        $this->assertSame('pay_3Nw7Yk1qPz9LmX4cRv2TbH8d', $payment->id);
        $this->assertCount(2, $this->history);
        $this->assertCount(1, $this->sleeps);
    }

    public function test_it_never_retries_a_post_answered_with_a_server_error(): void
    {
        // The payment may exist already (the wallet timed out after it was created).
        try {
            $this->client([
                self::error(504, 'api_error', 'wallet_unreachable'),
                self::json(201, self::payment()),
            ])->payments()->create(['amount' => 2500]);
            $this->fail('No exception thrown.');
        } catch (ApiException $exception) {
            $this->assertSame('wallet_unreachable', $exception->errorCode);
        }

        $this->assertCount(1, $this->history);
    }

    public function test_a_rate_limited_post_is_retried_with_the_same_idempotency_key(): void
    {
        $this->client([
            self::error(429, 'rate_limit_error', 'rate_limited'),
            self::json(201, self::payment()),
        ])->payments()->create(['amount' => 2500]);

        $this->assertCount(2, $this->history);
        $this->assertSame($this->request(0)->getHeaderLine('Idempotency-Key'), $this->request(1)->getHeaderLine('Idempotency-Key'));
    }

    public function test_it_waits_as_long_as_retry_after_says(): void
    {
        $this->client([
            new Response(429, ['Retry-After' => '3'], (string) json_encode(['error' => ['type' => 'rate_limit_error', 'code' => 'rate_limited', 'message' => 'Slow down.']])),
            self::json(200, self::payment()),
        ])->payments()->retrieve('pay_1');

        $this->assertSame([3.0], $this->sleeps);
    }

    public function test_it_retries_while_the_first_request_with_the_key_is_running(): void
    {
        $this->client([
            self::error(409, 'invalid_request_error', 'idempotency_key_in_use'),
            self::json(201, self::payment()),
        ])->payments()->create(['amount' => 2500], 'order-1');

        $this->assertCount(2, $this->history);
    }

    public function test_it_gives_up_after_max_retries(): void
    {
        $this->expectException(RateLimitException::class);

        try {
            $this->client([
                self::error(429, 'rate_limit_error', 'rate_limited'),
                self::error(429, 'rate_limit_error', 'rate_limited'),
                self::error(429, 'rate_limit_error', 'rate_limited'),
            ], maxRetries: 2)->payments()->retrieve('pay_1');
        } finally {
            $this->assertCount(3, $this->history);
        }
    }

    public function test_a_network_failure_is_retried_then_reported(): void
    {
        $fail = fn () => new ConnectException('Connection refused', new Request('POST', 'https://pay.example.test/v1/payments'));

        try {
            $this->client([$fail(), $fail()], maxRetries: 1)->payments()->create(['amount' => 2500]);
            $this->fail('No exception thrown.');
        } catch (ApiConnectionException $exception) {
            $this->assertInstanceOf(ChebekaException::class, $exception);
            $this->assertStringContainsString('same idempotency key', $exception->getMessage());
        }

        $this->assertCount(2, $this->history);
        $this->assertSame($this->request(0)->getHeaderLine('Idempotency-Key'), $this->request(1)->getHeaderLine('Idempotency-Key'));
    }

    public function test_an_unreadable_answer_is_an_api_exception(): void
    {
        $this->expectException(ApiException::class);
        $this->expectExceptionMessage('unexpected body');

        $this->client([new Response(502, [], '<html>Bad gateway</html>')], maxRetries: 0)->payments()->retrieve('pay_1');
    }
}
