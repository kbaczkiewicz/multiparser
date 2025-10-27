<?php

declare(strict_types=1);

namespace Kbaczkiewicz\Multiparser\Validation;

use Kbaczkiewicz\Multiparser\Schema\TypedSchema;
use Kbaczkiewicz\Multiparser\Validation\Exception\DataDoesNotMatchSchemaError;
use Kbaczkiewicz\Multiparser\Validation\Exception\ExpectedKeysMissingError;

final readonly class Validator implements ValidatorInterface
{
    public function validate(array $data, TypedSchema $schema): void
    {
        $missingKeys = $schema->getMissingKeys($data);
        if (count($missingKeys) > 0) {
            throw new ExpectedKeysMissingError($missingKeys);
        }

        if (!$schema->isValid($data)) {
            throw new DataDoesNotMatchSchemaError();
        }
    }
}
