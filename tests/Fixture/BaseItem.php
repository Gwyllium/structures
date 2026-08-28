<?php

declare(strict_types=1);

namespace Gwyllium\Structures\Tests\Fixture;

class BaseItem implements Item
{
    public function __construct(private string $name)
    {
    }

    /** @psalm-mutation-free */
    public function name(): string
    {
        return $this->name;
    }

    public function rename(string $name): void
    {
        $this->name = $name;
    }
}
