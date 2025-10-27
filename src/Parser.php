<?php

declare(strict_types=1);

namespace Kbaczkiewicz\Multiparser;

use Kbaczkiewicz\Multiparser\Mapping\DataMapper;
use Kbaczkiewicz\Multiparser\Schema\Builder\SchemaFactory;
use Kbaczkiewicz\Multiparser\Validation\Validator;

final readonly class Parser
{
    public function __construct(private SchemaFactory $schemaFactory, private Validator $validator, private DataMapper $mapper)
    {
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, mixed> $inputSchema
     * @param MappingDefinition $mappingDefinition
     * @param array<string, mixed> $outputSchema
     * @return TypedResult
     */
    public function parse(
        array $data,
        array $inputSchema,
        MappingDefinition $mappingDefinition,
        array $outputSchema
    ): TypedResult {
        $inputSchema = $this->schemaFactory->build($inputSchema);
        $this->validator->validate($data, $inputSchema->typed());
        $outputSchema = $this->schemaFactory->build($outputSchema);
        $mappedData = $this->mapper->map($mappingDefinition, $data);
        $this->validator->validate($mappedData, $outputSchema->typed());

        return new TypedResult($mappedData, $outputSchema);
    }
}
