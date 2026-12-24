<?php

namespace PiShift\Chebeka\Exceptions;

/**
 * The request has a mistake, or asks for something that can't be done now (400, 404, 422).
 */
class InvalidRequestException extends ApiErrorException {}
