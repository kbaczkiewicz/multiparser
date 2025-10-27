<?php

declare(strict_types=1);

namespace Kbaczkiewicz\Multiparser\Mapping;

use Kbaczkiewicz\Multiparser\MappingDefinition;

final readonly class DataMapper
{
    public function __construct(private FieldValueExtractor $extractor, private DataAssigner $assigner)
    {
    }

    public function map(MappingDefinition $definition, array $input): array
    {
        $output = [];

        foreach ($definition->rules as $inPath => $outPath) {
            $value = $this->extractor->extract($input, $inPath);
            $this->assigner->assign($output, $outPath, $value);
        }

        return $output;
    }
}
