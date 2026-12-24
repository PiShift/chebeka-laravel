<?php

namespace PiShift\Chebeka\Exceptions;

/**
 * A wallet or Chebeka had a problem (5xx). The client already retried.
 */
class ApiException extends ApiErrorException {}
