<?php

declare(strict_types=1);

namespace Kbaczkiewicz\Multiparser\Schema\Builder\Exception;

final class IncorrectFieldTypeError extends SchemaIsIncorrectException
{
    public function __construct(string $fieldName, string $type)
    {
        parent::__construct("Incorrect type '{$type}' for field '{$fieldName}'");
    }
}
