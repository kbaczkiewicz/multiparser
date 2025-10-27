<?php

declare(strict_types=1);

namespace Kbaczkiewicz\Multiparser\Mapping;

final readonly class MappingDefinition
{
    /**
     * @param array<string, string> $rules
     */
    public function __construct(public array $rules)
    {
    }
}
