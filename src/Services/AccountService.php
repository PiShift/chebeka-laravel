<?php

namespace PiShift\Chebeka\Services;

use PiShift\Chebeka\Requestor;
use PiShift\Chebeka\Resources\Account;

final class AccountService
{
    public function __construct(private readonly Requestor $requestor)
    {
        //
    }

    /**
     * The business and mode of your API key. Handy to check a key works.
     */
    public function retrieve(): Account
    {
        return Account::fromArray($this->requestor->request('GET', 'account'));
    }
}
