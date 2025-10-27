<?php

declare(strict_types=1);

namespace Kbaczkiewicz\Multiparser;

use Kbaczkiewicz\Multiparser\Schema\Schema;

final readonly class TypedResult
{
    public function __construct(private array $data, private Schema $schema)
    {
    }

    public function get(): array
    {
        $typedSchema = $this->schema->typed();
        $typedSchema->assert($this->data);

        return $this->data;
    }
}
