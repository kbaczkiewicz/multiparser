<?php

declare(strict_types=1);

namespace Kbaczkiewicz\Multiparser\Schema\Builder;

use Kbaczkiewicz\Multiparser\Schema\FieldType;
use Kbaczkiewicz\Multiparser\Schema\ComplexField;
use Kbaczkiewicz\Multiparser\Schema\Field;
use Kbaczkiewicz\Multiparser\Schema\Builder\Exception\FieldTypeMissingError;
use Kbaczkiewicz\Multiparser\Schema\Builder\Exception\IncorrectFieldTypeError;
use Kbaczkiewicz\Multiparser\Schema\Builder\Exception\EmptyComplexFieldElementsListError;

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