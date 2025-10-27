<?php

declare(strict_types=1);

namespace Kbaczkiewicz\Multiparser\Schema\Builder\Exception;

final class EmptyComplexFieldElementsListError extends SchemaIsIncorrectException
{
    public function __construct(string $fieldName)
    {
        parent::__construct("Complex field '{$fieldName}' has no elements.");
    }
}
