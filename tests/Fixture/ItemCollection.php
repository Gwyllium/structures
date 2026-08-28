<?php

declare(strict_types=1);

namespace Gwyllium\Structures\Tests\Fixture;

use Gwyllium\Structures\Collection;

/**
 * @extends Collection<Item>
 * @psalm-immutable
 */
final class ItemCollection extends Collection
{
    /**
     * @return class-string<Item>
     * @psalm-pure
     */
    protected static function itemType(): string
    {
        return Item::class;
    }
}
