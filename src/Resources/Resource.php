<?php

namespace PiShift\Chebeka\Resources;

use DateTimeImmutable;

/**
 * An object from the API, with typed properties and the raw answer.
 */
abstract class Resource implements \JsonSerializable
{
    /**
     * @param  array<string, mixed>  $raw
     */
    protected function __construct(protected readonly array $raw)
    {
        //
    }

    /**
     * The object exactly as the API returned it.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->raw;
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->raw;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected static function string(array $data, string $key): string
    {
        return is_scalar($data[$key] ?? null) ? (string) $data[$key] : '';
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected static function nullableString(array $data, string $key): ?string
    {
        return is_scalar($data[$key] ?? null) ? (string) $data[$key] : null;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected static function int(array $data, string $key): int
    {
        return is_numeric($data[$key] ?? null) ? (int) $data[$key] : 0;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected static function date(array $data, string $key): ?DateTimeImmutable
    {
        $value = $data[$key] ?? null;

        if (! is_string($value) || $value === '') {
            return null;
        }

        return new DateTimeImmutable($value);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected static function array(array $data, string $key): array
    {
        $value = $data[$key] ?? null;

        /** @var array<string, mixed> */
        return is_array($value) ? $value : [];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, string|null>
     */
    protected static function metadata(array $data): array
    {
        return array_map(fn ($value) => $value === null ? null : (string) (is_scalar($value) ? $value : ''), self::array($data, 'metadata'));
    }
}
