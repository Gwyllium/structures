<?php

declare(strict_types=1);

namespace Gwyllium\Structures\Tests\Collection\Exception;

use Gwyllium\Structures\Collection\Exception\IndexOutOfBounds;
use Gwyllium\Structures\Tests\Fixture\BaseItem;
use Gwyllium\Structures\Tests\Fixture\ItemCollection;
use OutOfBoundsException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class IndexOutOfBoundsTest extends TestCase
{
    /** @return iterable<string, array{int, int}> */
    public static function invalidIndexProvider(): iterable
    {
        yield 'negative' => [-1, 1];
        yield 'equal to size' => [1, 1];
        yield 'empty collection' => [0, 0];
    }

    #[DataProvider('invalidIndexProvider')]
    public function testInvalidIndexContainsStructuredContext(int $index, int $size): void
    {
        $collection = $size === 0
            ? new ItemCollection()
            : new ItemCollection([new BaseItem('item')]);

        try {
            $collection->get($index);
            self::fail('An invalid index was accepted.');
        } catch (IndexOutOfBounds $exception) {
            self::assertInstanceOf(OutOfBoundsException::class, $exception);
            self::assertSame($index, $exception->index());
            self::assertSame($size, $exception->collectionSize());
            self::assertStringContainsString((string) $index, $exception->getMessage());
            self::assertStringContainsString((string) $size, $exception->getMessage());
        }
    }
}
