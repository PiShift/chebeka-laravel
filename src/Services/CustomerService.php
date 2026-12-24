<?php

namespace PiShift\Chebeka\Services;

use PiShift\Chebeka\Requestor;
use PiShift\Chebeka\Resources\Customer;
use PiShift\Chebeka\Resources\Page;

final class CustomerService
{
    public function __construct(private readonly Requestor $requestor)
    {
        //
    }

    public function retrieve(string $id): Customer
    {
        return Customer::fromArray($this->requestor->request('GET', 'customers/'.rawurlencode($id)));
    }

    /**
     * Your customers, newest first. Filter by "phone" to find one.
     *
     * @param  array{limit?: int, starting_after?: string, phone?: string}  $params
     * @return Page<Customer>
     */
    public function all(array $params = []): Page
    {
        $answer = $this->requestor->request('GET', 'customers', $params);
        $rows = is_array($answer['data'] ?? null) ? $answer['data'] : [];

        return new Page(
            array_values(array_map(fn ($row) => Customer::fromArray(is_array($row) ? $row : []), $rows)),
            (bool) ($answer['has_more'] ?? false),
            fn (string $after) => $this->all([...$params, 'starting_after' => $after]),
        );
    }
}
