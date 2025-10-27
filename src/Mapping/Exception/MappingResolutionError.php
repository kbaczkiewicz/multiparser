<?php

declare(strict_types=1);

namespace Kbaczkiewicz\Multiparser\Mapping\Exception;

use RuntimeException;

class MappingResolutionError extends RuntimeException
{
    public function __construct(string $message)
    {
        parent::__construct($message);
    }
}
