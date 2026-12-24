<?php

namespace PiShift\Chebeka\Laravel\Events;

/**
 * The wallet refused the payment. $payment->failureCode says why.
 */
class PaymentFailed extends PaymentEvent {}
