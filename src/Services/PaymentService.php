<?php

namespace PiShift\Chebeka\Services;

use PiShift\Chebeka\Requestor;
use PiShift\Chebeka\Resources\Page;
use PiShift\Chebeka\Resources\Payment;

final class PaymentService
{
    public function __construct(private readonly Requestor $requestor)
    {
        //
    }

    /**
     * Create a payment. With a "wallet", it starts at once and nextAction tells the
     * customer what to do; without one, the customer picks the wallet later.
     *
     * @param  array{amount: int, wallet?: string, reference?: string, description?: string, customer_phone?: string, customer?: string, customer_name?: string, customer_email?: string, expires_in?: int, metadata?: array<string, string|null>}  $params
     * @param  string|null  $idempotencyKey  your own key, such as the order id; a random one otherwise
     */
    public function create(array $params, ?string $idempotencyKey = null): Payment
    {
        return Payment::fromArray($this->requestor->request('POST', 'payments', $params, $idempotencyKey));
    }

    public function retrieve(string $id): Payment
    {
        return Payment::fromArray($this->requestor->request('GET', 'payments/'.rawurlencode($id)));
    }

    /**
     * Your payments, newest first.
     *
     * @param  array{limit?: int, starting_after?: string, status?: string, wallet?: string, reference?: string, created_from?: string, created_to?: string}  $params
     * @return Page<Payment>
     */
    public function all(array $params = []): Page
    {
        $answer = $this->requestor->request('GET', 'payments', $params);
        $rows = is_array($answer['data'] ?? null) ? $answer['data'] : [];

        return new Page(
            array_values(array_map(fn ($row) => Payment::fromArray(is_array($row) ? $row : []), $rows)),
            (bool) ($answer['has_more'] ?? false),
            fn (string $after) => $this->all([...$params, 'starting_after' => $after]),
        );
    }

    /**
     * Send the one-time code the customer received (Bankily), with the phone that pays.
     */
    public function submitOtp(string $id, string $otp, string $phone, ?string $idempotencyKey = null): Payment
    {
        return Payment::fromArray($this->requestor->request('POST', 'payments/'.rawurlencode($id).'/otp', [
            'otp' => $otp,
            'phone' => $phone,
        ], $idempotencyKey));
    }

    /**
     * Cancel a payment the customer has not paid yet.
     */
    public function cancel(string $id, ?string $idempotencyKey = null): Payment
    {
        return Payment::fromArray($this->requestor->request('POST', 'payments/'.rawurlencode($id).'/cancel', [], $idempotencyKey));
    }
}
