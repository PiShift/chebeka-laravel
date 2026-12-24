<?php

namespace PiShift\Chebeka\Resources;

/**
 * The business an API key belongs to.
 */
final class Account extends Resource
{
    public readonly string $id;

    public readonly string $name;

    public readonly string $country;

    public readonly bool $livemode;

    /**
     * @param  array<string, mixed>  $data
     */
    private function __construct(array $data)
    {
        parent::__construct($data);
        $this->id = self::string($data, 'id');
        $this->name = self::string($data, 'name');
        $this->country = self::string($data, 'country');
        $this->livemode = (bool) ($data['livemode'] ?? false);

    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self($data);
    }
}
