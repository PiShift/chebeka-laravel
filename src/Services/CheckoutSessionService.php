<?php

namespace PiShift\Chebeka\Services;

use PiShift\Chebeka\Requestor;
use PiShift\Chebeka\Resources\CheckoutSession;

final class CheckoutSessionService
{
    public function __construct(private readonly Requestor $requestor)
    {
        //
    }

    /**
     * Create a hosted payment page, then redirect the customer to its url.
     *
     * @param  array{amount: int, success_url: string, cancel_url: string, wallet?: string, reference?: string, description?: string, customer_phone?: string, locale?: string, expires_in?: int, metadata?: array<string, string|null>}  $params
     * @param  string|null  $idempotencyKey  your own key, such as the order id; a random one otherwise
     */
    public function create(array $params, ?string $idempotencyKey = null): CheckoutSession
    {
        return CheckoutSession::fromArray($this->requestor->request('POST', 'checkout_sessions', $params, $idempotencyKey));
    }

    /**
     * Retrieve a session, for example on your success_url page: it's paid when isComplete().
     */
    public function retrieve(string $id): CheckoutSession
    {
        return CheckoutSession::fromArray($this->requestor->request('GET', 'checkout_sessions/'.rawurlencode($id)));
    }
}
