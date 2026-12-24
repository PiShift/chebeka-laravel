<?php

namespace PiShift\Chebeka\Exceptions;

use RuntimeException;

/**
 * The API answered with an error: {"error": {"type", "code", "message", "param", "doc_url"}}.
 * Branch on errorCode, which never changes; the message is for developers.
 */
class ApiErrorException extends RuntimeException implements ChebekaException
{
    public function __construct(
        string $message,
        public readonly int $httpStatus,
        public readonly string $type,
        public readonly string $errorCode,
        public readonly ?string $param = null,
        public readonly ?string $docUrl = null,
        public readonly ?string $requestId = null,
    ) {
        parent::__construct($message, $httpStatus);
    }

    /**
     * The exception class for an API error, from its "type".
     *
     * @param  array<string, mixed>  $error
     */
    public static function fromResponse(int $status, array $error, ?string $requestId): self
    {
        $type = is_string($error['type'] ?? null) ? $error['type'] : 'api_error';
        $code = is_string($error['code'] ?? null) ? $error['code'] : 'unknown_error';
        $message = is_string($error['message'] ?? null) ? $error['message'] : "The Chebeka API answered {$status}.";
        $param = is_string($error['param'] ?? null) ? $error['param'] : null;
        $docUrl = is_string($error['doc_url'] ?? null) ? $error['doc_url'] : null;

        $class = match (true) {
            $type === 'authentication_error' => AuthenticationException::class,
            $type === 'permission_error' => PermissionException::class,
            $type === 'rate_limit_error' => RateLimitException::class,
            str_starts_with($code, 'idempotency_key_') => IdempotencyException::class,
            $type === 'invalid_request_error' => InvalidRequestException::class,
            default => ApiException::class,
        };

        return new $class($message, $status, $type, $code, $param, $docUrl, $requestId);
    }
}
