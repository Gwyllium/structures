<?php

declare(strict_types=1);

namespace Gwyllium\Structures\Tests\Fixture;

use Gwyllium\Structures\Collection;

/**
 * @extends Collection<BaseItem>
 * @psalm-immutable
 */
final class BaseItemCollection extends Collection
{
    /**
     * @return class-string<BaseItem>
     * @psalm-pure
     */
    protected static function itemType(): string
    {
        return BaseItem::class;
    }
}
