<?php

namespace PiShift\Chebeka\Laravel\Facades;

use Illuminate\Support\Facades\Facade;
use PiShift\Chebeka\Services\AccountService;
use PiShift\Chebeka\Services\CheckoutSessionService;
use PiShift\Chebeka\Services\CustomerService;
use PiShift\Chebeka\Services\PaymentService;

/**
 * @method static PaymentService payments()
 * @method static CheckoutSessionService checkoutSessions()
 * @method static CustomerService customers()
 * @method static AccountService account()
 *
 * @see \PiShift\Chebeka\Chebeka
 */
class Chebeka extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \PiShift\Chebeka\Chebeka::class;
    }
}
