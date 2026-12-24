<?php

namespace PiShift\Chebeka\Exceptions;

use RuntimeException;

/**
 * Chebeka could not be reached, or didn't answer in time, even after retries.
 * A POST may still have gone through: retry it with the same idempotency key.
 */
class ApiConnectionException extends RuntimeException implements ChebekaException {}
