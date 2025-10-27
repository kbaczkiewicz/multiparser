<?php

declare(strict_types=1);

namespace Kbaczkiewicz\Multiparser;

use Kbaczkiewicz\Multiparser\Schema\SchemaInterface;

class Parser
{
    public function transform(
        array $input,
        SchemaInterface $inputSchema,
        SchemaInterface $outputSchema
    ): array {
    }
}