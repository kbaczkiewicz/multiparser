<?php

declare(strict_types=1);

namespace Kbaczkiewicz\Multiparser\Validation;

use Kbaczkiewicz\Multiparser\Schema\TypedSchema;

interface ValidatorInterface
{
    public function validate(array $data, TypedSchema $schema): void;
}