<?php

declare(strict_types=1);

namespace Kbaczkiewicz\Multiparser\Mapping\Exception;

final class UnexpectedEmptyListError extends MappingResolutionError
{
    public function __construct(string $originalPath)
    {
        parent::__construct(sprintf('The structure under path %s is empty', $originalPath));
    }
}
