<?php

declare (strict_types=1);

namespace Kbaczkiewicz\Multiparser\Validation\Exception;

final class ExpectedKeysMissingError extends DataValidationAgainstSchemaError
{
    public function __construct(array $keysMissing)
    {
        parent::__construct(sprintf('Mandatory keys are missing: %s', join(', ', $keysMissing)));
    }
}