<?php

namespace PiShift\Chebeka;

use PiShift\Chebeka\Exceptions\SignatureVerificationException;
use PiShift\Chebeka\Resources\Event;
use UnexpectedValueException;

/**
 * Checks webhooks. Chebeka signs each one with your endpoint's secret:
 * Chebeka-Signature: t=<unix time>,v1=<hex HMAC-SHA256 of "t.body">.
 */
final class Webhook
{
    public const SIGNATURE_HEADER = 'Chebeka-Signature';

    public const DEFAULT_TOLERANCE = 300;

    /**
     * Check the signature and return the event. Pass the RAW request body,
     * not JSON you decoded and encoded again.
     *
     * @throws SignatureVerificationException when the signature is missing, wrong or older than $tolerance seconds
     * @throws UnexpectedValueException when the body is not a JSON event
     */
    public static function constructEvent(string $payload, ?string $signatureHeader, #[\SensitiveParameter] string $secret, int $tolerance = self::DEFAULT_TOLERANCE, ?int $now = null): Event
    {
        self::verifySignature($payload, $signatureHeader, $secret, $tolerance, $now);

        try {
            $data = json_decode($payload, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new UnexpectedValueException('The webhook body is not valid JSON.', 0, $exception);
        }

        if (! is_array($data) || ($data['object'] ?? null) !== 'event') {
            throw new UnexpectedValueException('The webhook body is not a Chebeka event.');
        }

        /** @var array<string, mixed> $data */
        return Event::fromArray($data);
    }

    /**
     * @throws SignatureVerificationException
     */
    public static function verifySignature(string $payload, ?string $signatureHeader, #[\SensitiveParameter] string $secret, int $tolerance = self::DEFAULT_TOLERANCE, ?int $now = null): void
    {
        if ($secret === '') {
            throw new SignatureVerificationException('No webhook signing secret configured. Copy it from the dashboard, under Developers → Webhooks.');
        }

        if ($signatureHeader === null || trim($signatureHeader) === '') {
            throw new SignatureVerificationException('The request has no Chebeka-Signature header.');
        }

        $timestamp = 0;
        $signatures = [];

        foreach (explode(',', $signatureHeader) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, '');

            if ($key === 't' && ctype_digit($value)) {
                $timestamp = (int) $value;
            } elseif ($key === 'v1') {
                $signatures[] = $value;
            }
        }

        if ($timestamp === 0 || $signatures === []) {
            throw new SignatureVerificationException('The Chebeka-Signature header is malformed.');
        }

        if (abs(($now ?? time()) - $timestamp) > $tolerance) {
            throw new SignatureVerificationException('The webhook signature is too old. Check your server clock if this keeps happening.');
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$payload, $secret);

        foreach ($signatures as $signature) {
            if (hash_equals($expected, $signature)) {
                return;
            }
        }

        throw new SignatureVerificationException('The webhook signature does not match. Check the endpoint\'s signing secret.');
    }
}
