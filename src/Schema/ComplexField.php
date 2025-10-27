<?php

declare(strict_types=1);

namespace Kbaczkiewicz\Multiparser\Schema;

class ComplexField
{
    /**
     * @param array<int, Field|ComplexField> $elements
     */
    public function __construct(public string $name, public FieldType $type, public array $elements)
    {
    }
}
