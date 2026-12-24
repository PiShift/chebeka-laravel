<?php

namespace PiShift\Chebeka\Resources;

/**
 * What the customer must do in their wallet app while a payment is open.
 */
final class NextAction extends Resource
{
    /** The customer pays $code in their wallet app; the payment turns paid on its own. */
    public const PAY_CODE = 'pay_code';

    /** The customer gets a one-time code: submit it with payments()->submitOtp(). */
    public const WALLET_OTP = 'wallet_otp';

    public readonly string $type;

    public readonly string $wallet;

    public readonly ?string $code;

    public readonly ?string $merchantCode;

    /** Ready-to-show instructions, in English. */
    public readonly string $instructions;

    /**
     * @param  array<string, mixed>  $data
     */
    private function __construct(array $data)
    {
        parent::__construct($data);
        $this->type = self::string($data, 'type');
        $this->wallet = self::string($data, 'wallet');
        $this->code = self::nullableString($data, 'code');
        $this->merchantCode = self::nullableString($data, 'merchant_code');
        $this->instructions = self::string($data, 'instructions');

    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self($data);
    }

    public function needsOtp(): bool
    {
        return $this->type === self::WALLET_OTP;
    }
}
