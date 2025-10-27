<?php

declare(strict_types=1);

namespace Kbaczkiewicz\Multiparser\Mapping\Exception;

final class MissingSourcePathError extends MappingResolutionError
{
    public function __construct(string $path)
    {
        parent::__construct(sprintf('Cannot resolve input path "%s" in provided data.', $path));
    }
}
