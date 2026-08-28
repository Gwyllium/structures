<?php

declare(strict_types=1);

namespace Gwyllium\Structures\Collection\Exception;

use OutOfBoundsException;

final class IndexOutOfBounds extends OutOfBoundsException
{
    public function __construct(
        private readonly int $index,
        private readonly int $collectionSize,
    ) {
        parent::__construct(sprintf(
            'Index %d is out of bounds for a collection of size %d.',
            $index,
            $collectionSize,
        ));
    }

    public function index(): int
    {
        return $this->index;
    }

    public function collectionSize(): int
    {
        return $this->collectionSize;
    }
}
