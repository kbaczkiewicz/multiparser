<?php

declare(strict_types=1);

namespace Kbaczkiewicz\Multiparser\Schema\Builder;

use Kbaczkiewicz\Multiparser\Schema\Schema;

final readonly class SchemaFactory
{
    public function __construct(private FieldParser $fieldParser)
    {
    }

    /**
     * @param array<string, mixed> $rawSchema
     */
    public function build(array $rawSchema): Schema
    {
        $definition = [];
        foreach ($rawSchema as $fieldName => $fieldRawDefinition) {
            $field = $this->fieldParser->parseField($fieldName, $fieldRawDefinition);
            $definition[] = $field;
        }

        return new Schema($definition);
    }
}
