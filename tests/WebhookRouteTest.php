<?php

namespace PiShift\Chebeka\Laravel\Tests;

use Illuminate\Support\Facades\Event;
use PiShift\Chebeka\Laravel\Events\PaymentFailed;
use PiShift\Chebeka\Laravel\Events\PaymentPaid;
use PiShift\Chebeka\Laravel\Events\WebhookReceived;

final class WebhookRouteTest extends TestCase
{
    /**
     * @param  array<string, mixed>  $payment
     */
    private static function body(string $type = 'payment.paid', array $payment = []): string
    {
        return (string) json_encode([
            'id' => 'evt_1',
            'object' => 'event',
            'type' => $type,
            'created' => time(),
            'livemode' => false,
            'data' => ['object' => ['id' => 'pay_1', 'object' => 'payment', 'amount' => 1500, 'currency' => 'MRU', 'status' => 'paid', 'reference' => 'CMD-1042', 'metadata' => [], ...$payment]],
        ]);
    }

    private function deliver(string $body, ?string $signature)
    {
        return $this->call('POST', '/chebeka/webhook', [], [], [], array_filter([
            'CONTENT_TYPE' => 'application/json',
            'HTTP_CHEBEKA_SIGNATURE' => $signature,
        ]), $body);
    }

    private static function sign(string $body, ?int $time = null, string $secret = self::WEBHOOK_SECRET): string
    {
        $time ??= time();

        return 't='.$time.',v1='.hash_hmac('sha256', $time.'.'.$body, $secret);
    }

    public function test_a_signed_payment_paid_webhook_fires_its_events(): void
    {
        Event::fake([WebhookReceived::class, PaymentPaid::class, PaymentFailed::class]);
        $body = self::body();

        $this->deliver($body, self::sign($body))->assertOk()->assertJson(['received' => true]);

        Event::assertDispatched(WebhookReceived::class, fn (WebhookReceived $event) => $event->event->id === 'evt_1');
        Event::assertDispatched(PaymentPaid::class, fn (PaymentPaid $event) => $event->payment->reference === 'CMD-1042' && $event->payment->isPaid());
        Event::assertNotDispatched(PaymentFailed::class);
    }

    public function test_a_failed_payment_fires_payment_failed(): void
    {
        Event::fake([WebhookReceived::class, PaymentPaid::class, PaymentFailed::class]);
        $body = self::body('payment.failed', ['status' => 'failed', 'failure_code' => 'insufficient_funds']);

        $this->deliver($body, self::sign($body))->assertOk();

        Event::assertDispatched(PaymentFailed::class, fn (PaymentFailed $event) => $event->payment->failureCode === 'insufficient_funds');
    }

    public function test_other_events_only_fire_webhook_received(): void
    {
        Event::fake([WebhookReceived::class, PaymentPaid::class, PaymentFailed::class]);
        $body = (string) json_encode(['id' => 'evt_2', 'object' => 'event', 'type' => 'webhook.test', 'created' => time(), 'livemode' => false, 'data' => ['object' => ['object' => 'webhook_endpoint']]]);

        $this->deliver($body, self::sign($body))->assertOk();

        Event::assertDispatched(WebhookReceived::class);
        Event::assertNotDispatched(PaymentPaid::class);
    }

    public function test_a_bad_signature_is_refused_and_fires_nothing(): void
    {
        Event::fake([WebhookReceived::class, PaymentPaid::class, PaymentFailed::class]);
        $body = self::body();

        $this->deliver($body, self::sign($body, secret: 'whsec_other'))->assertStatus(400);
        $this->deliver($body, self::sign($body, time() - 600))->assertStatus(400);
        $this->deliver($body, null)->assertStatus(400);

        Event::assertNotDispatched(WebhookReceived::class);
        Event::assertNotDispatched(PaymentPaid::class);
    }

    public function test_without_a_secret_every_webhook_is_refused(): void
    {
        Event::fake([WebhookReceived::class, PaymentPaid::class, PaymentFailed::class]);
        config()->set('chebeka.webhook.secret', null);
        $body = self::body();

        $this->deliver($body, self::sign($body))->assertStatus(500);

        Event::assertNotDispatched(WebhookReceived::class);
        Event::assertNotDispatched(PaymentPaid::class);
    }

    public function test_no_csrf_token_is_needed(): void
    {
        $body = self::body();

        // A web-group route would answer 419 here.
        $this->deliver($body, self::sign($body))->assertOk();
    }
}
