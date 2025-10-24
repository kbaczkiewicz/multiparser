<?php

declare(strict_types=1);

namespace Statscore\Multiparser\Schema\Builder\Exception;

final class FieldTypeMissingError extends SchemaIsIncorrectException
{
    public function __construct(string $fieldName)
    {
        parent::__construct("No type for field: {$fieldName}");
    }
}
