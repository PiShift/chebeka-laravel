<?php

namespace PiShift\Chebeka\Tests\Client;

use PiShift\Chebeka\Resources\NextAction;
use PiShift\Chebeka\Resources\Payment;

final class PaymentsTest extends TestCase
{
    public function test_it_creates_a_payment_with_a_json_body_and_an_idempotency_key(): void
    {
        $payment = $this->client([self::json(201, self::payment())])->payments()->create([
            'amount' => 2500,
            'wallet' => 'sedad',
            'reference' => 'CMD-1043',
            'customer_phone' => '+22236123456',
            'metadata' => ['order_id' => '1043'],
        ]);

        $request = $this->request();
        $this->assertSame('POST', $request->getMethod());
        $this->assertSame('/v1/payments', $request->getUri()->getPath());
        $this->assertSame('application/json', $request->getHeaderLine('Content-Type'));
        $this->assertSame(['amount' => 2500, 'wallet' => 'sedad', 'reference' => 'CMD-1043', 'customer_phone' => '+22236123456', 'metadata' => ['order_id' => '1043']], $this->body());
        $this->assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $request->getHeaderLine('Idempotency-Key'));

        $this->assertSame('pay_3Nw7Yk1qPz9LmX4cRv2TbH8d', $payment->id);
        $this->assertSame(2500, $payment->amount);
        $this->assertSame(Payment::PENDING, $payment->status);
        $this->assertTrue($payment->isOpen());
        $this->assertFalse($payment->isPaid());
        $this->assertSame(['order_id' => '1043'], $payment->metadata);
        $this->assertInstanceOf(NextAction::class, $payment->nextAction);
        $this->assertSame(NextAction::PAY_CODE, $payment->nextAction->type);
        $this->assertSame('482915', $payment->nextAction->code);
        $this->assertFalse($payment->nextAction->needsOtp());
        $this->assertSame('2026-11-30T12:30:00+00:00', $payment->expiresAt?->format(DATE_ATOM));
        $this->assertNull($payment->paidAt);
        $this->assertSame(self::payment(), $payment->toArray());
    }

    public function test_it_sends_your_own_idempotency_key(): void
    {
        $this->client([self::json(201, self::payment())])->payments()->create(['amount' => 2500], 'order-1043');

        $this->assertSame('order-1043', $this->request()->getHeaderLine('Idempotency-Key'));
    }

    public function test_it_retrieves_a_payment(): void
    {
        $payment = $this->client([self::json(200, self::payment(['status' => 'paid', 'next_action' => null, 'paid_at' => '2026-11-30T12:02:11Z']))])
            ->payments()->retrieve('pay_3Nw7Yk1qPz9LmX4cRv2TbH8d');

        $this->assertSame('/v1/payments/pay_3Nw7Yk1qPz9LmX4cRv2TbH8d', $this->request()->getUri()->getPath());
        $this->assertTrue($payment->isPaid());
        $this->assertNull($payment->nextAction);
        $this->assertNotNull($payment->paidAt);
    }

    public function test_it_lists_payments_with_filters(): void
    {
        $page = $this->client([self::json(200, ['object' => 'list', 'url' => '/v1/payments', 'has_more' => false, 'data' => [self::payment(), self::payment(['id' => 'pay_2'])]])])
            ->payments()->all(['status' => 'paid', 'limit' => 2]);

        $this->assertSame('status=paid&limit=2', $this->request()->getUri()->getQuery());
        $this->assertCount(2, $page);
        $this->assertFalse($page->hasMore);
        $this->assertSame(['pay_3Nw7Yk1qPz9LmX4cRv2TbH8d', 'pay_2'], array_map(fn (Payment $payment) => $payment->id, iterator_to_array($page)));
    }

    public function test_auto_paging_walks_every_page(): void
    {
        $client = $this->client([
            self::json(200, ['object' => 'list', 'has_more' => true, 'data' => [self::payment(['id' => 'pay_1']), self::payment(['id' => 'pay_2'])]]),
            self::json(200, ['object' => 'list', 'has_more' => false, 'data' => [self::payment(['id' => 'pay_3'])]]),
        ]);

        $ids = [];

        foreach ($client->payments()->all(['limit' => 2, 'status' => 'paid'])->autoPaging() as $payment) {
            $ids[] = $payment->id;
        }

        $this->assertSame(['pay_1', 'pay_2', 'pay_3'], $ids);
        $this->assertSame('limit=2&status=paid&starting_after=pay_2', $this->request(1)->getUri()->getQuery());
    }

    public function test_it_submits_the_customers_otp(): void
    {
        $payment = $this->client([self::json(200, self::payment(['status' => 'paid', 'wallet' => 'bankily', 'next_action' => null]))])
            ->payments()->submitOtp('pay_3Nw7Yk1qPz9LmX4cRv2TbH8d', '4821', '+22236123456');

        $this->assertSame('/v1/payments/pay_3Nw7Yk1qPz9LmX4cRv2TbH8d/otp', $this->request()->getUri()->getPath());
        $this->assertSame(['otp' => '4821', 'phone' => '+22236123456'], $this->body());
        $this->assertTrue($payment->isPaid());
    }

    public function test_it_cancels_a_payment(): void
    {
        $payment = $this->client([self::json(200, self::payment(['status' => 'canceled', 'next_action' => null]))])
            ->payments()->cancel('pay_3Nw7Yk1qPz9LmX4cRv2TbH8d');

        $this->assertSame('/v1/payments/pay_3Nw7Yk1qPz9LmX4cRv2TbH8d/cancel', $this->request()->getUri()->getPath());
        $this->assertSame('{}', (string) $this->request()->getBody());
        $this->assertSame(Payment::CANCELED, $payment->status);
    }

    public function test_an_otp_wallet_says_so(): void
    {
        $payment = $this->client([self::json(201, self::payment([
            'status' => 'awaiting_otp',
            'wallet' => 'bankily',
            'next_action' => ['type' => 'wallet_otp', 'wallet' => 'bankily', 'code' => null, 'merchant_code' => null, 'instructions' => 'Generate a code.'],
        ]))])->payments()->create(['amount' => 2500, 'wallet' => 'bankily']);

        $this->assertTrue($payment->needsOtp());
        $this->assertTrue($payment->nextAction?->needsOtp());
    }
}
