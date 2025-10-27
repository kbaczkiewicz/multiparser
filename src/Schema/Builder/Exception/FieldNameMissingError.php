<?php

declare(strict_types=1);

namespace Kbaczkiewicz\Multiparser\Schema\Builder\Exception;

final class FieldNameMissingError extends SchemaIsIncorrectException
{
    public function __construct()
    {
        parent::__construct("Schema field is missing a name");
    }
}
