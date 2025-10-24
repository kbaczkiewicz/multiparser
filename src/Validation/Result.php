<?php

declare (strict_types = 1);

namespace Statscore\Multiparser\Validation;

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
