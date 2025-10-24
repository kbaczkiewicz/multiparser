<?php

declare(strict_types=1);

namespace Statscore\Multiparser\Mapper;

use Statscore\Multiparser\Schema\SchemaInterface;

interface MapperInterface
{
    public function map(array $input, SchemaInterface $inputSchema, SchemaInterface $outputSchema): array;
}