<?php

declare(strict_types=1);

namespace Statscore\Multiparser\Validation;

use Statscore\Multiparser\Schema\SchemaInterface;

interface ValidatorInterface
{
    public function validate(array $data, SchemaInterface $schema): Result;
}