<?php

declare(strict_types=1);

namespace Gwyllium\Structures\Tests\Fixture;

interface Item
{
    /** @psalm-mutation-free */
    public function name(): string;

    public function rename(string $name): void;
}
