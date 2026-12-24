<?php

namespace PiShift\Chebeka\Resources;

use DateTimeImmutable;

/**
 * A webhook event. The same event can arrive twice: use $id to skip repeats.
 */
final class Event extends Resource
{
    public const PAYMENT_CREATED = 'payment.created';

    public const PAYMENT_PAID = 'payment.paid';

    public const PAYMENT_FAILED = 'payment.failed';

    public const PAYMENT_EXPIRED = 'payment.expired';

    public const PAYMENT_REFUNDED = 'payment.refunded';

    public const WALLET_DISCONNECTED = 'wallet.disconnected';

    public const WEBHOOK_TEST = 'webhook.test';

    public readonly string $id;

    public readonly string $type;

    public readonly ?DateTimeImmutable $created;

    public readonly bool $livemode;

    /**
     * data.object as sent: a payment for payment.* events.
     *
     * @var array<string, mixed>
     */
    public readonly array $object;

    /**
     * @param  array<string, mixed>  $data
     */
    private function __construct(array $data)
    {
        parent::__construct($data);
        $this->id = self::string($data, 'id');
        $this->type = self::string($data, 'type');
        $this->created = is_numeric($data['created'] ?? null) ? (new DateTimeImmutable)->setTimestamp((int) $data['created']) : null;
        $this->livemode = (bool) ($data['livemode'] ?? false);
        $this->object = self::array(self::array($data, 'data'), 'object');

    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self($data);
    }

    /**
     * The payment in a payment.* event, or null for other events.
     */
    public function payment(): ?Payment
    {
        return ($this->object['object'] ?? null) === 'payment' ? Payment::fromArray($this->object) : null;
    }
}
