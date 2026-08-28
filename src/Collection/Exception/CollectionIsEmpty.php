<?php

declare(strict_types=1);

namespace Gwyllium\Structures\Collection\Exception;

use UnderflowException;

final class CollectionIsEmpty extends UnderflowException
{
    public function __construct()
    {
        parent::__construct('Collection is empty.');
    }
}
