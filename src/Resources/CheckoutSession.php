<?php

namespace PiShift\Chebeka\Resources;

use DateTimeImmutable;

/**
 * A hosted payment page for one amount. Send the customer to $url.
 */
final class CheckoutSession extends Resource
{
    public const OPEN = 'open';

    public const COMPLETE = 'complete';

    public const EXPIRED = 'expired';

    public readonly string $id;

    /** The hosted checkout page. Redirect the customer here. */
    public readonly string $url;

    public readonly string $status;

    public readonly int $amount;

    public readonly string $currency;

    public readonly ?string $wallet;

    public readonly ?string $reference;

    public readonly ?string $description;

    public readonly ?string $customerPhone;

    /** @var array<string, string|null> */
    public readonly array $metadata;

    public readonly string $successUrl;

    public readonly string $cancelUrl;

    public readonly ?string $locale;

    /** The newest payment attempt, or null before the customer picks a wallet. */
    public readonly ?Payment $payment;

    public readonly bool $livemode;

    public readonly ?DateTimeImmutable $expiresAt;

    public readonly ?DateTimeImmutable $completedAt;

    public readonly ?DateTimeImmutable $createdAt;

    /**
     * @param  array<string, mixed>  $data
     */
    private function __construct(array $data)
    {
        parent::__construct($data);
        $this->id = self::string($data, 'id');
        $this->url = self::string($data, 'url');
        $this->status = self::string($data, 'status');
        $this->amount = self::int($data, 'amount');
        $this->currency = self::string($data, 'currency');
        $this->wallet = self::nullableString($data, 'wallet');
        $this->reference = self::nullableString($data, 'reference');
        $this->description = self::nullableString($data, 'description');
        $this->customerPhone = self::nullableString($data, 'customer_phone');
        $this->metadata = self::metadata($data);
        $this->successUrl = self::string($data, 'success_url');
        $this->cancelUrl = self::string($data, 'cancel_url');
        $this->locale = self::nullableString($data, 'locale');
        $this->payment = is_array($data['payment'] ?? null) ? Payment::fromArray(self::array($data, 'payment')) : null;
        $this->livemode = (bool) ($data['livemode'] ?? false);
        $this->expiresAt = self::date($data, 'expires_at');
        $this->completedAt = self::date($data, 'completed_at');
        $this->createdAt = self::date($data, 'created_at');

    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self($data);
    }

    /**
     * Paid. Check this (or wait for payment.paid) before delivering, never the redirect alone.
     */
    public function isComplete(): bool
    {
        return $this->status === self::COMPLETE;
    }
}
