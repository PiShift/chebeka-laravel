<?php

namespace PiShift\Chebeka\Resources;

use DateTimeImmutable;

/**
 * One attempt to collect an amount through one wallet. Amounts are whole MRU.
 */
final class Payment extends Resource
{
    public const PENDING = 'pending';

    public const AWAITING_OTP = 'awaiting_otp';

    public const PAID = 'paid';

    public const FAILED = 'failed';

    public const EXPIRED = 'expired';

    public const CANCELED = 'canceled';

    public const REFUNDED = 'refunded';

    public readonly string $id;

    /** Whole MRU: 1500 is 1 500 MRU. */
    public readonly int $amount;

    public readonly string $currency;

    public readonly string $status;

    public readonly ?string $wallet;

    public readonly ?string $reference;

    public readonly ?string $description;

    public readonly ?string $customer;

    public readonly ?string $customerPhone;

    public readonly ?string $walletReference;

    public readonly ?string $failureCode;

    public readonly ?string $failureMessage;

    /** @var array<string, string|null> */
    public readonly array $metadata;

    public readonly ?string $checkoutSession;

    public readonly ?NextAction $nextAction;

    public readonly bool $livemode;

    public readonly ?DateTimeImmutable $expiresAt;

    public readonly ?DateTimeImmutable $paidAt;

    public readonly ?DateTimeImmutable $canceledAt;

    public readonly ?DateTimeImmutable $createdAt;

    /**
     * @param  array<string, mixed>  $data
     */
    private function __construct(array $data)
    {
        parent::__construct($data);
        $this->id = self::string($data, 'id');
        $this->amount = self::int($data, 'amount');
        $this->currency = self::string($data, 'currency');
        $this->status = self::string($data, 'status');
        $this->wallet = self::nullableString($data, 'wallet');
        $this->reference = self::nullableString($data, 'reference');
        $this->description = self::nullableString($data, 'description');
        $this->customer = self::nullableString($data, 'customer');
        $this->customerPhone = self::nullableString($data, 'customer_phone');
        $this->walletReference = self::nullableString($data, 'wallet_reference');
        $this->failureCode = self::nullableString($data, 'failure_code');
        $this->failureMessage = self::nullableString($data, 'failure_message');
        $this->metadata = self::metadata($data);
        $this->checkoutSession = self::nullableString($data, 'checkout_session');
        $this->nextAction = is_array($data['next_action'] ?? null) ? NextAction::fromArray(self::array($data, 'next_action')) : null;
        $this->livemode = (bool) ($data['livemode'] ?? false);
        $this->expiresAt = self::date($data, 'expires_at');
        $this->paidAt = self::date($data, 'paid_at');
        $this->canceledAt = self::date($data, 'canceled_at');
        $this->createdAt = self::date($data, 'created_at');

    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self($data);
    }

    public function isPaid(): bool
    {
        return $this->status === self::PAID;
    }

    /**
     * Still waiting for the customer: pending or awaiting an OTP.
     */
    public function isOpen(): bool
    {
        return in_array($this->status, [self::PENDING, self::AWAITING_OTP], true);
    }

    public function needsOtp(): bool
    {
        return $this->status === self::AWAITING_OTP;
    }
}
