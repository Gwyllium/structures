<?php

declare(strict_types=1);

namespace Gwyllium\Structures\Shared\Exception;

use InvalidArgumentException;

final class InvalidItem extends InvalidArgumentException
{
    public function __construct(
        private readonly string $expectedType,
        private readonly string $actualType,
    ) {
        parent::__construct(sprintf(
            'Expected an instance of %s, got %s.',
            $expectedType,
            $actualType,
        ));
    }

    public function expectedType(): string
    {
        return $this->expectedType;
    }

    public function actualType(): string
    {
        return $this->actualType;
    }
}
