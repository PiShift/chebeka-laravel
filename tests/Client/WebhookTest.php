<?php

namespace PiShift\Chebeka\Tests\Client;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use PiShift\Chebeka\Exceptions\SignatureVerificationException;
use PiShift\Chebeka\Resources\Event;
use PiShift\Chebeka\Webhook;
use UnexpectedValueException;

final class WebhookTest extends TestCase
{
    private const SECRET = 'whsec_test_secret';

    private static function body(): string
    {
        return (string) json_encode([
            'id' => 'evt_1',
            'object' => 'event',
            'type' => 'payment.paid',
            'created' => 1764504131,
            'livemode' => false,
            'data' => ['object' => ['id' => 'pay_1', 'object' => 'payment', 'amount' => 1500, 'currency' => 'MRU', 'status' => 'paid', 'metadata' => []]],
        ]);
    }

    /**
     * Signed the way Chebeka signs (App\Webhooks\Signature::header).
     */
    private static function sign(string $body, int $time, string $secret = self::SECRET): string
    {
        return 't='.$time.',v1='.hash_hmac('sha256', $time.'.'.$body, $secret);
    }

    public function test_it_returns_the_event_for_a_valid_signature(): void
    {
        $event = Webhook::constructEvent(self::body(), self::sign(self::body(), time()), self::SECRET);

        $this->assertSame('evt_1', $event->id);
        $this->assertSame(Event::PAYMENT_PAID, $event->type);
        $this->assertSame(1764504131, $event->created?->getTimestamp());
        $this->assertSame('pay_1', $event->payment()?->id);
        $this->assertTrue($event->payment()?->isPaid());
    }

    public function test_it_accepts_any_matching_v1_signature(): void
    {
        $time = time();
        $header = 't='.$time.',v1=deadbeef,v1='.hash_hmac('sha256', $time.'.'.self::body(), self::SECRET);

        $this->assertSame('evt_1', Webhook::constructEvent(self::body(), $header, self::SECRET)->id);
    }

    /**
     * @return iterable<string, array{string, ?string, string}>
     */
    public static function refused(): iterable
    {
        $body = self::body();

        yield 'changed body' => [$body.' ', self::sign($body, time()), 'does not match'];
        yield 'other secret' => [$body, self::sign($body, time(), 'whsec_other'), 'does not match'];
        yield 'too old' => [$body, self::sign($body, time() - 301), 'too old'];
        yield 'no header' => [$body, null, 'no Chebeka-Signature'];
        yield 'malformed' => [$body, 'v1=abc', 'malformed'];
    }

    #[DataProvider('refused')]
    public function test_it_refuses_bad_signatures(string $body, ?string $header, string $reason): void
    {
        $this->expectException(SignatureVerificationException::class);
        $this->expectExceptionMessage($reason);

        Webhook::constructEvent($body, $header, self::SECRET);
    }

    public function test_it_refuses_without_a_secret(): void
    {
        $this->expectException(SignatureVerificationException::class);
        $this->expectExceptionMessage('No webhook signing secret');

        Webhook::constructEvent(self::body(), self::sign(self::body(), time()), '');
    }

    public function test_a_signed_body_that_is_not_an_event_is_refused(): void
    {
        $this->expectException(UnexpectedValueException::class);

        Webhook::constructEvent('{"hello":1}', self::sign('{"hello":1}', time()), self::SECRET);
    }

    public function test_other_events_have_no_payment(): void
    {
        $body = (string) json_encode(['id' => 'evt_2', 'object' => 'event', 'type' => 'webhook.test', 'created' => time(), 'livemode' => false, 'data' => ['object' => ['object' => 'webhook_endpoint']]]);

        $this->assertNull(Webhook::constructEvent($body, self::sign($body, time()), self::SECRET)->payment());
    }
}
