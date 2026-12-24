<?php

namespace PiShift\Chebeka\Exceptions;

/**
 * Too many requests with one key (429). The client already retried.
 */
class RateLimitException extends ApiErrorException {}
