<?php

namespace PiShift\Chebeka\Resources;

use Closure;
use Countable;
use Generator;
use IteratorAggregate;
use Traversable;

/**
 * One page of a list, newest first. Iterate it for this page, or
 * autoPaging() to walk every page until the end.
 *
 * @template T of Resource
 *
 * @implements IteratorAggregate<int, T>
 */
final class Page implements Countable, IteratorAggregate
{
    /**
     * @param  list<T>  $data
     * @param  Closure(string): Page<T>  $next  loads the page after an id
     */
    public function __construct(
        public readonly array $data,
        public readonly bool $hasMore,
        private readonly Closure $next,
    ) {
        //
    }

    /**
     * @return Traversable<int, T>
     */
    public function getIterator(): Traversable
    {
        yield from $this->data;
    }

    public function count(): int
    {
        return count($this->data);
    }

    /**
     * Every object, this page and the ones after it, loading pages as needed.
     *
     * @return Generator<int, T>
     */
    public function autoPaging(): Generator
    {
        $page = $this;

        while (true) {
            yield from $page->data;

            $last = $page->data === [] ? null : $page->data[array_key_last($page->data)];

            if (! $page->hasMore || $last === null) {
                return;
            }

            $page = ($page->next)($this->idOf($last));
        }
    }

    /**
     * @param  T  $object
     */
    private function idOf(Resource $object): string
    {
        $id = $object->toArray()['id'] ?? '';

        return is_scalar($id) ? (string) $id : '';
    }
}
