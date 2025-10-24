<?php

declare(strict_types=1);

namespace Statscore\Multiparser\Schema\Builder;

use Statscore\Multiparser\Schema\FieldType;
use Statscore\Multiparser\Schema\ComplexField;
use Statscore\Multiparser\Schema\Field;
use Statscore\Multiparser\Schema\Builder\Exception\FieldTypeMissingError;
use Statscore\Multiparser\Schema\Builder\Exception\IncorrectFieldTypeError;
use Statscore\Multiparser\Schema\Builder\Exception\EmptyComplexFieldElementsListError;

final readonly class FieldParser
{
    /**
     * @param array<string, mixed> $definition
     */
    public function parseField(string $name, array $definition): Field|ComplexField
    {
        if (!isset($definition['type'])) {
            throw new FieldTypeMissingError($name);
        }

        $type = FieldType::tryFrom($definition['type']);
        if (null === $type) {
            throw new IncorrectFieldTypeError($name, $definition['type']);
        }

        if ($type->isSimple()) {
            return new Field($name, $type);
        }

        if (empty($definition['elements'])) {
            throw new EmptyComplexFieldElementsListError($name);
        }

        $elements = [];
        foreach ($definition['elements'] as $subName => $subDef) {
            $elements[] = $this->parseField($subName, $subDef);
        }

        return new ComplexField($name, $type, $elements);
    }
}