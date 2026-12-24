<?php

namespace PiShift\Chebeka\Laravel\Events;

use PiShift\Chebeka\Resources\Event;
use PiShift\Chebeka\Resources\Payment;

/**
 * A verified payment.* webhook, with its payment.
 */
abstract class PaymentEvent
{
    public function __construct(public readonly Payment $payment, public readonly Event $event)
    {
        //
    }

    /**
     * The event class for a webhook type, or null when there is none.
     *
     * @return class-string<PaymentEvent>|null
     */
    public static function for(string $type): ?string
    {
        return match ($type) {
            Event::PAYMENT_CREATED => PaymentCreated::class,
            Event::PAYMENT_PAID => PaymentPaid::class,
            Event::PAYMENT_FAILED => PaymentFailed::class,
            Event::PAYMENT_EXPIRED => PaymentExpired::class,
            Event::PAYMENT_REFUNDED => PaymentRefunded::class,
            default => null,
        };
    }
}
