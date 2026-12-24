<?php

namespace PiShift\Chebeka\Exceptions;

use RuntimeException;

/**
 * A webhook's Chebeka-Signature header is missing, wrong or too old. Answer 400.
 */
class SignatureVerificationException extends RuntimeException implements ChebekaException {}
