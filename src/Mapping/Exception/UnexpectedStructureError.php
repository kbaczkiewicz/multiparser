<?php

declare(strict_types=1);

namespace Kbaczkiewicz\Multiparser\Mapping\Exception;

final class UnexpectedStructureError extends MappingResolutionError
{
    public function __construct(string $path, string $actualType)
    {
        parent::__construct(sprintf(
            'Unexpected structure while resolving path "%s": expected array, got %s.',
            $path,
            $actualType
        ));
    }
}
