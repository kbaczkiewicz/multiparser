<?php

declare (strict_types = 1);

namespace Kbaczkiewicz\Multiparser\Validation;

final readonly class Result
{
    public function __construct(
        public array $errors = []
    ) {}

    public function isValid(): bool
    {
        return empty($this->errors);
    }
}
