<?php

declare(strict_types=1);

namespace Gwyllium\Structures\Tests\Collection\Exception;

use Gwyllium\Structures\Collection\Exception\CollectionIsEmpty;
use Gwyllium\Structures\Tests\Fixture\ItemCollection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use UnderflowException;

final class CollectionIsEmptyTest extends TestCase
{
    /** @return iterable<string, array{callable(): object}> */
    public static function failingOperationProvider(): iterable
    {
        yield 'first' => [static fn (): object => (new ItemCollection())->firstOrFail()];
        yield 'last' => [static fn (): object => (new ItemCollection())->lastOrFail()];
    }

    #[DataProvider('failingOperationProvider')]
    public function testEmptyRequiredOperationsThrow(callable $operation): void
    {
        $this->expectException(CollectionIsEmpty::class);
        $this->expectException(UnderflowException::class);
        $this->expectExceptionMessage('Collection is empty.');

        $operation();
    }
}
