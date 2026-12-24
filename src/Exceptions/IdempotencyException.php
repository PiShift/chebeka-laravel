<?php

namespace PiShift\Chebeka\Exceptions;

/**
 * The Idempotency-Key was used for a different request, or the first one is still running (409).
 */
class IdempotencyException extends InvalidRequestException {}
