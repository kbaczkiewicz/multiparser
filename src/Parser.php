<?php

declare(strict_types=1);

namespace Statscore\Multiparser;

use Statscore\Multiparser\Schema\SchemaInterface;

class Parser
{
    public function transform(
        array $input,
        SchemaInterface $inputSchema,
        SchemaInterface $outputSchema
    ): array {
    }
}