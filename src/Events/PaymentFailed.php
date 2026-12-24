<?php

namespace PiShift\Chebeka\Events;

/**
 * The wallet refused the payment. $payment->failureCode says why.
 */
class PaymentFailed extends PaymentEvent {}
