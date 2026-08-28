<?php

declare(strict_types=1);

namespace Gwyllium\Structures\Tests\Shared\Exception;

use Gwyllium\Structures\Shared\Exception\InvalidItem;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class InvalidItemTest extends TestCase
{
    public function testExceptionContainsStructuredTypeContext(): void
    {
        $exception = new InvalidItem('ExpectedType', 'ActualType');

        self::assertInstanceOf(InvalidArgumentException::class, $exception);
        self::assertSame('ExpectedType', $exception->expectedType());
        self::assertSame('ActualType', $exception->actualType());
        self::assertStringContainsString('ExpectedType', $exception->getMessage());
        self::assertStringContainsString('ActualType', $exception->getMessage());
    }
}
