<?php

declare(strict_types=1);

namespace Gwyllium\Structures\Tests;

use Gwyllium\Structures\Shared\Exception\InvalidItem;
use Gwyllium\Structures\Tests\Fixture\BaseItem;
use Gwyllium\Structures\Tests\Fixture\BaseItemCollection;
use Gwyllium\Structures\Tests\Fixture\ChildItem;
use Gwyllium\Structures\Tests\Fixture\ForeignItem;
use Gwyllium\Structures\Tests\Fixture\Item;
use Gwyllium\Structures\Tests\Fixture\ItemCollection;
use LogicException;
use PHPUnit\Framework\TestCase;
use TypeError;

final class CollectionTest extends TestCase
{
    public function testEmptyCollectionCanBeCreated(): void
    {
        $collection = new ItemCollection();

        self::assertSame(0, $collection->count());
        self::assertSame(0, count($collection));
        self::assertTrue($collection->isEmpty());
        self::assertFalse($collection->isNotEmpty());
        self::assertNull($collection->first());
        self::assertNull($collection->last());
        self::assertSame([], $collection->toArray());
    }

    public function testInputKeysAreDiscardedAndIterationOrderIsPreserved(): void
    {
        $first = new BaseItem('first');
        $second = new BaseItem('second');

        /** @psalm-suppress ArgumentTypeCoercion Runtime normalization is under test. */
        $collection = new ItemCollection(['second' => $first, 10 => $second]);

        self::assertSame([$first, $second], $collection->toArray());
        self::assertSame([$first, $second], iterator_to_array($collection));
        self::assertSame($first, $collection->first());
        self::assertSame($second, $collection->last());
        self::assertSame($second, $collection->get(1));
        self::assertTrue($collection->isNotEmpty());
    }

    public function testToArrayCannotChangeCollectionStorageButItemsRemainMutable(): void
    {
        $item = new BaseItem('before');
        $collection = new ItemCollection([$item]);
        $copy = $collection->toArray();

        $copy[] = new BaseItem('another');

        self::assertSame(1, $collection->count());

        $item->rename('after');

        self::assertSame('after', $collection->first()?->name());
    }

    public function testContainsUsesIdentityComparison(): void
    {
        $stored = new BaseItem('same value');
        $differentInstance = new BaseItem('same value');
        $collection = new ItemCollection([$stored]);

        self::assertTrue($collection->contains($stored));
        self::assertFalse($collection->contains($differentInstance));
    }

    public function testAnyAndEveryUseExpectedLogicalSemantics(): void
    {
        $first = new BaseItem('first');
        $second = new BaseItem('second');
        $collection = new ItemCollection([$first, $second]);

        self::assertTrue($collection->any(
            static fn (Item $item): bool => $item->name() === 'second',
        ));
        self::assertFalse($collection->any(
            static fn (Item $item): bool => $item->name() === 'missing',
        ));
        self::assertTrue($collection->every(
            static fn (Item $item): bool => $item->name() !== '',
        ));
        self::assertFalse($collection->every(
            static fn (Item $item): bool => $item->name() === 'first',
        ));
        self::assertTrue((new ItemCollection())->every(
            static fn (Item $item): bool => $item->name() !== '',
        ));
    }

    public function testAnyAndEveryShortCircuit(): void
    {
        $first = new BaseItem('first');
        $second = new BaseItem('second');
        $collection = new ItemCollection([$first, $second]);

        self::assertTrue($collection->any(
            static fn (Item $item): bool => $item === $first
                ? true
                : throw new LogicException('any() did not short-circuit'),
        ));
        self::assertFalse($collection->every(
            static fn (Item $item): bool => $item === $first
                ? false
                : throw new LogicException('every() did not short-circuit'),
        ));
    }

    public function testFilterPreservesOrderAndCanReuseCurrentInstance(): void
    {
        $first = new BaseItem('keep');
        $second = new BaseItem('drop');
        $third = new BaseItem('keep');
        $collection = new ItemCollection([$first, $second, $third]);

        $filtered = $collection->filter(
            static fn (Item $item): bool => $item->name() === 'keep',
        );

        self::assertSame([$first, $third], $filtered->toArray());
        self::assertSame([$first, $second, $third], $collection->toArray());
        self::assertSame(
            $collection,
            $collection->filter(static fn (Item $item): bool => $item->name() !== ''),
        );
    }

    public function testPartitionPreservesOrderAndCanReuseCurrentInstance(): void
    {
        $first = new BaseItem('keep');
        $second = new BaseItem('drop');
        $third = new BaseItem('keep');
        $collection = new ItemCollection([$first, $second, $third]);

        [$matched, $unmatched] = $collection->partition(
            static fn (Item $item): bool => $item->name() === 'keep',
        );

        self::assertSame([$first, $third], $matched->toArray());
        self::assertSame([$second], $unmatched->toArray());

        [$all, $none] = $collection->partition(
            static fn (Item $item): bool => $item->name() !== '',
        );

        self::assertSame($collection, $all);
        self::assertTrue($none->isEmpty());
    }

    public function testWithAndWithManyAppendWithoutChangingOriginalCollection(): void
    {
        $first = new BaseItem('first');
        $second = new BaseItem('second');
        $third = new BaseItem('third');
        $collection = new ItemCollection([$first]);

        $withOne = $collection->with($second);
        /** @psalm-suppress ArgumentTypeCoercion Runtime normalization is under test. */
        $withMany = $withOne->withMany([10 => $third]);

        self::assertSame([$first], $collection->toArray());
        self::assertSame([$first, $second], $withOne->toArray());
        self::assertSame([$first, $second, $third], $withMany->toArray());
        self::assertSame($collection, $collection->withMany([]));
    }

    public function testWithoutRemovesEveryOccurrenceOfSameInstance(): void
    {
        $removed = new BaseItem('removed');
        $retained = new BaseItem('retained');
        $missing = new BaseItem('missing');
        $collection = new ItemCollection([$removed, $retained, $removed]);

        $result = $collection->without($removed);

        self::assertSame([$retained], $result->toArray());
        self::assertSame([$removed, $retained, $removed], $collection->toArray());
        self::assertSame($collection, $collection->without($missing));
    }

    public function testWithoutManyRemovesEveryOccurrenceOfEveryIdentity(): void
    {
        $first = new BaseItem('first');
        $second = new BaseItem('second');
        $third = new BaseItem('third');
        $collection = new ItemCollection([$first, $second, $first, $third, $second]);

        /** @psalm-suppress ArgumentTypeCoercion Runtime normalization is under test. */
        $result = $collection->withoutMany([10 => $first, 20 => $second]);

        self::assertSame([$third], $result->toArray());
        self::assertSame($collection, $collection->withoutMany([]));
        self::assertSame($collection, $collection->withoutMany([new BaseItem('missing')]));
    }

    public function testClassInterfaceAndInheritanceTypesAreSupported(): void
    {
        $base = new BaseItem('base');
        $child = new ChildItem('child');

        self::assertSame([$base, $child], (new ItemCollection([$base, $child]))->toArray());
        self::assertSame([$base, $child], (new BaseItemCollection([$base, $child]))->toArray());
    }

    public function testWrongObjectIsRejectedByEveryItemAcceptingOperation(): void
    {
        $collection = new ItemCollection();
        $foreign = new ForeignItem();

        $operations = [
            /** @psalm-suppress InvalidArgument */
            static fn (): ItemCollection => new ItemCollection([$foreign]),
            /** @psalm-suppress InvalidArgument */
            static fn (): ItemCollection => $collection->with($foreign),
            /** @psalm-suppress InvalidArgument */
            static fn (): ItemCollection => $collection->withMany([$foreign]),
            /** @psalm-suppress InvalidArgument */
            static fn (): bool => $collection->contains($foreign),
            /** @psalm-suppress InvalidArgument */
            static fn (): ItemCollection => $collection->without($foreign),
            /** @psalm-suppress InvalidArgument */
            static fn (): ItemCollection => $collection->withoutMany([$foreign]),
        ];

        foreach ($operations as $operation) {
            try {
                $operation();
                self::fail('An incompatible object was accepted.');
            } catch (InvalidItem $exception) {
                self::assertSame(Item::class, $exception->expectedType());
                self::assertSame(ForeignItem::class, $exception->actualType());
            }
        }
    }

    public function testScalarArgumentsCauseTypeError(): void
    {
        $collection = new ItemCollection();

        $operations = [
            /** @psalm-suppress InvalidArgument */
            static fn (): ItemCollection => new ItemCollection(['invalid']),
            /** @psalm-suppress InvalidArgument */
            static fn (): ItemCollection => $collection->with('invalid'),
            /** @psalm-suppress InvalidArgument */
            static fn (): ItemCollection => $collection->withMany(['invalid']),
            /** @psalm-suppress InvalidArgument */
            static fn (): bool => $collection->contains('invalid'),
            /** @psalm-suppress InvalidArgument */
            static fn (): ItemCollection => $collection->without('invalid'),
            /** @psalm-suppress InvalidArgument */
            static fn (): ItemCollection => $collection->withoutMany(['invalid']),
        ];

        foreach ($operations as $operation) {
            try {
                $operation();
                self::fail('A scalar item was accepted.');
            } catch (TypeError) {
                self::assertTrue(true);
            }
        }
    }
}
