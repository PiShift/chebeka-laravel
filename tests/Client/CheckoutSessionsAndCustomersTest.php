<?php

namespace PiShift\Chebeka\Tests\Client;

use PiShift\Chebeka\Resources\CheckoutSession;

final class CheckoutSessionsAndCustomersTest extends TestCase
{
    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private static function session(array $overrides = []): array
    {
        return [
            'id' => 'cs_Rk2v9TqLw3XbNp8sY1aH4dZe6Jm0Qx5F',
            'object' => 'checkout_session',
            'url' => 'https://pay.example.test/checkout/cs_Rk2v9TqLw3XbNp8sY1aH4dZe6Jm0Qx5F',
            'status' => 'open',
            'amount' => 1500,
            'currency' => 'MRU',
            'wallet' => null,
            'reference' => 'CMD-1042',
            'description' => 'Commande de 3 abayas',
            'customer_phone' => null,
            'metadata' => [],
            'success_url' => 'https://shop.example/merci?session={CHECKOUT_SESSION_ID}',
            'cancel_url' => 'https://shop.example/panier',
            'locale' => null,
            'payment' => null,
            'livemode' => false,
            'expires_at' => '2026-11-30T12:30:00Z',
            'completed_at' => null,
            'created_at' => '2026-11-30T12:00:00Z',
            ...$overrides,
        ];
    }

    public function test_it_creates_a_checkout_session(): void
    {
        $session = $this->client([self::json(201, self::session())])->checkoutSessions()->create([
            'amount' => 1500,
            'reference' => 'CMD-1042',
            'success_url' => 'https://shop.example/merci?session={CHECKOUT_SESSION_ID}',
            'cancel_url' => 'https://shop.example/panier',
        ], 'order-1042');

        $this->assertSame('/v1/checkout_sessions', $this->request()->getUri()->getPath());
        $this->assertSame('order-1042', $this->request()->getHeaderLine('Idempotency-Key'));
        $this->assertSame('https://shop.example/merci?session={CHECKOUT_SESSION_ID}', $this->body()['success_url']);
        $this->assertSame('https://pay.example.test/checkout/cs_Rk2v9TqLw3XbNp8sY1aH4dZe6Jm0Qx5F', $session->url);
        $this->assertSame(CheckoutSession::OPEN, $session->status);
        $this->assertFalse($session->isComplete());
        $this->assertNull($session->payment);
        $this->assertSame([], $session->metadata);
    }

    public function test_a_retrieved_session_carries_its_paid_payment(): void
    {
        $session = $this->client([self::json(200, self::session([
            'status' => 'complete',
            'completed_at' => '2026-11-30T12:02:11Z',
            'payment' => self::payment(['status' => 'paid', 'next_action' => null, 'checkout_session' => 'cs_Rk2v9TqLw3XbNp8sY1aH4dZe6Jm0Qx5F']),
        ]))])->checkoutSessions()->retrieve('cs_Rk2v9TqLw3XbNp8sY1aH4dZe6Jm0Qx5F');

        $this->assertSame('/v1/checkout_sessions/cs_Rk2v9TqLw3XbNp8sY1aH4dZe6Jm0Qx5F', $this->request()->getUri()->getPath());
        $this->assertTrue($session->isComplete());
        $this->assertTrue($session->payment?->isPaid());
        $this->assertSame('cs_Rk2v9TqLw3XbNp8sY1aH4dZe6Jm0Qx5F', $session->payment?->checkoutSession);
    }

    public function test_it_finds_a_customer_by_phone(): void
    {
        $page = $this->client([self::json(200, ['object' => 'list', 'has_more' => false, 'data' => [[
            'id' => 'cus_1', 'object' => 'customer', 'phone' => '+22236123456', 'name' => 'Mariem Sidi', 'email' => null, 'livemode' => false, 'created_at' => '2026-11-02T09:14:00Z',
        ]]])])->customers()->all(['phone' => '+22236123456']);

        $this->assertSame('phone=%2B22236123456', $this->request()->getUri()->getQuery());
        $this->assertSame('Mariem Sidi', $page->data[0]->name);
    }

    public function test_it_retrieves_a_customer(): void
    {
        $customer = $this->client([self::json(200, [
            'id' => 'cus_1', 'object' => 'customer', 'phone' => '+22236123456', 'name' => null, 'email' => 'm@example.com', 'livemode' => false, 'created_at' => '2026-11-02T09:14:00Z',
        ])])->customers()->retrieve('cus_1');

        $this->assertSame('/v1/customers/cus_1', $this->request()->getUri()->getPath());
        $this->assertSame('+22236123456', $customer->phone);
        $this->assertNull($customer->name);
    }
}
