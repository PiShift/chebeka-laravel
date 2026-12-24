<?php

namespace PiShift\Chebeka\Resources;

use DateTimeImmutable;

/**
 * Someone who paid you, recognised by their phone number.
 */
final class Customer extends Resource
{
    public readonly string $id;

    public readonly string $phone;

    public readonly ?string $name;

    public readonly ?string $email;

    public readonly bool $livemode;

    public readonly ?DateTimeImmutable $createdAt;

    /**
     * @param  array<string, mixed>  $data
     */
    private function __construct(array $data)
    {
        parent::__construct($data);
        $this->id = self::string($data, 'id');
        $this->phone = self::string($data, 'phone');
        $this->name = self::nullableString($data, 'name');
        $this->email = self::nullableString($data, 'email');
        $this->livemode = (bool) ($data['livemode'] ?? false);
        $this->createdAt = self::date($data, 'created_at');

    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self($data);
    }
}
