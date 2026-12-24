<?php

namespace PiShift\Chebeka\Exceptions;

/**
 * The key may not do this, or the business can't take payments in this mode (403).
 */
class PermissionException extends ApiErrorException {}
