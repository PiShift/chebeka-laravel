<?php

namespace PiShift\Chebeka\Events;

/**
 * The customer paid. Deliver the order (once: the same event can arrive twice).
 */
class PaymentPaid extends PaymentEvent {}
