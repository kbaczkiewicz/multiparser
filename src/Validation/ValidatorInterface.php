<?php

declare(strict_types=1);

namespace Kbaczkiewicz\Multiparser\Validation;

use Kbaczkiewicz\Multiparser\Schema\SchemaInterface;

interface ValidatorInterface
{
    public function validate(array $data, SchemaInterface $schema): Result;
}