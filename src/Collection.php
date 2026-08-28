<?php

declare(strict_types=1);

namespace Gwyllium\Structures;

use Countable;
use Generator;
use Gwyllium\Structures\Collection\Exception\CollectionIsEmpty;
use Gwyllium\Structures\Collection\Exception\IndexOutOfBounds;
use Gwyllium\Structures\Shared\Exception\InvalidItem;
use IteratorAggregate;
use Traversable;

/**
 * @template T of object
 * @implements IteratorAggregate<int, T>
 * @psalm-consistent-constructor
 * @psalm-immutable
 */
abstract class Collection implements IteratorAggregate, Countable
{
    /** @var list<T> */
    private readonly array $items;

    /**
     * @param list<T> $items
     */
    final public function __construct(array $items = [])
    {
        foreach ($items as $item) {
            $this->assertValidItem($item);
        }

        /** @psalm-suppress RedundantFunctionCall Runtime normalization is intentional. */
        $this->items = array_values($items);
    }

    /**
     * @return class-string<T>
     * @psalm-pure
     */
    abstract protected static function itemType(): string;

    public function count(): int
    {
        return count($this->items);
    }

    public function isEmpty(): bool
    {
        return $this->items === [];
    }

    public function isNotEmpty(): bool
    {
        return $this->items !== [];
    }

    /** @return T|null */
    public function first(): ?object
    {
        return $this->items[0] ?? null;
    }

    /** @return T */
    public function firstOrFail(): object
    {
        return $this->first() ?? throw new CollectionIsEmpty();
    }

    /** @return T|null */
    public function last(): ?object
    {
        if ($this->items === []) {
            return null;
        }

        return $this->items[array_key_last($this->items)];
    }

    /** @return T */
    public function lastOrFail(): object
    {
        return $this->last() ?? throw new CollectionIsEmpty();
    }

    /** @return T */
    public function get(int $index): object
    {
        if ($index < 0 || !array_key_exists($index, $this->items)) {
            throw new IndexOutOfBounds($index, $this->count());
        }

        return $this->items[$index];
    }

    /** @return list<T> */
    public function toArray(): array
    {
        return $this->items;
    }

    /** @return Generator<int, T> */
    public function getIterator(): Traversable
    {
        yield from $this->items;
    }

    /** @param T $item */
    public function contains(object $item): bool
    {
        $this->assertValidItem($item);

        foreach ($this->items as $storedItem) {
            if ($storedItem === $item) {
                return true;
            }
        }

        return false;
    }

    /** @param pure-callable(T): bool $predicate */
    public function any(callable $predicate): bool
    {
        foreach ($this->items as $item) {
            if ($predicate($item)) {
                return true;
            }
        }

        return false;
    }

    /** @param pure-callable(T): bool $predicate */
    public function every(callable $predicate): bool
    {
        foreach ($this->items as $item) {
            if (!$predicate($item)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param pure-callable(T): bool $predicate
     * @return static
     */
    public function filter(callable $predicate): static
    {
        $filtered = [];

        foreach ($this->items as $item) {
            if ($predicate($item)) {
                $filtered[] = $item;
            }
        }

        if (count($filtered) === $this->count()) {
            return $this;
        }

        return $this->newCollection($filtered);
    }

    /**
     * @param pure-callable(T): bool $predicate
     * @return array{0: static, 1: static}
     */
    public function partition(callable $predicate): array
    {
        $matched = [];
        $unmatched = [];

        foreach ($this->items as $item) {
            if ($predicate($item)) {
                $matched[] = $item;
            } else {
                $unmatched[] = $item;
            }
        }

        if (count($matched) === $this->count()) {
            return [$this, $this->newCollection()];
        }

        if (count($unmatched) === $this->count()) {
            return [$this->newCollection(), $this];
        }

        return [$this->newCollection($matched), $this->newCollection($unmatched)];
    }

    /**
     * @param T $item
     * @return static
     */
    public function with(object $item): static
    {
        $this->assertValidItem($item);

        return $this->newCollection([...$this->items, $item]);
    }

    /**
     * @param list<T> $items
     * @return static
     */
    public function withMany(array $items): static
    {
        foreach ($items as $item) {
            $this->assertValidItem($item);
        }

        /** @psalm-suppress RedundantFunctionCall Runtime normalization is intentional. */
        $items = array_values($items);

        if ($items === []) {
            return $this;
        }

        return $this->newCollection([...$this->items, ...$items]);
    }

    /**
     * @param T $item
     * @return static
     */
    public function without(object $item): static
    {
        $this->assertValidItem($item);

        $remaining = [];

        foreach ($this->items as $storedItem) {
            if ($storedItem !== $item) {
                $remaining[] = $storedItem;
            }
        }

        if (count($remaining) === $this->count()) {
            return $this;
        }

        return $this->newCollection($remaining);
    }

    /**
     * @param list<T> $items
     * @return static
     */
    public function withoutMany(array $items): static
    {
        foreach ($items as $item) {
            $this->assertValidItem($item);
        }

        /** @psalm-suppress RedundantFunctionCall Runtime normalization is intentional. */
        $items = array_values($items);

        if ($items === []) {
            return $this;
        }

        $remaining = [];

        foreach ($this->items as $storedItem) {
            foreach ($items as $item) {
                if ($storedItem === $item) {
                    continue 2;
                }
            }

            $remaining[] = $storedItem;
        }

        if (count($remaining) === $this->count()) {
            return $this;
        }

        return $this->newCollection($remaining);
    }

    /**
     * @param list<T> $items
     * @return static
     * @psalm-suppress UnsafeGenericInstantiation Runtime item validation preserves T.
     */
    private function newCollection(array $items = []): static
    {
        return new static($items);
    }

    /**
     * @psalm-assert T $item
     * @psalm-pure
     */
    private function assertValidItem(object $item): void
    {
        $expectedType = static::itemType();

        if (!$item instanceof $expectedType) {
            throw new InvalidItem($expectedType, get_debug_type($item));
        }
    }
}
