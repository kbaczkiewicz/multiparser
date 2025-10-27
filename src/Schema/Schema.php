<?php

declare(strict_types=1);

namespace Kbaczkiewicz\Multiparser\Schema;

use Kbaczkiewicz\Multiparser\Schema\Builder\Exception\IncorrectFieldTypeError;
use Flow\Types\Type;
use function Flow\Types\DSL\type_string;
use function Flow\Types\DSL\type_integer;
use function Flow\Types\DSL\type_boolean;
use function Flow\Types\DSL\type_datetime;
use function Flow\Types\DSL\type_list;
use function Flow\Types\DSL\type_structure;
use Kbaczkiewicz\Multiparser\Schema\Builder\Exception\EmptyComplexFieldElementsListError;

final readonly class Schema
{
    /**
     * @param array<int, Field|ComplexField> $definition
     */
    public function __construct(public array $definition)
    {
    }

    /**
     * @return array<string, Type>
     */
    public function typed(): array
    {
        $typed = [];

        foreach ($this->definition as $field) {
            $typed[$field->name] = $this->mapFieldToType($field);
        }

        return $typed;
    }

    private function mapFieldToType(Field|ComplexField $field): Type
    {
        $type = $field->type;

        if ($type->isSimple()) {
            return match ($type) {
                FieldType::String => type_string(),
                FieldType::Int => type_integer(),
                FieldType::Bool => type_boolean(),
                FieldType::DateTime => type_datetime(),
                default => throw new IncorrectFieldTypeError($field->name, $type->value),
            };
        }

        if (empty($field->elements)) {
            throw new EmptyComplexFieldElementsListError($field->name);
        }

        $typedStruct = [];
        foreach ($field->elements as $subField) {
            $typedStruct[$subField->name] = $this->mapFieldToType($subField);
        }

        $typedStruct = type_structure($typedStruct);

        return FieldType::List === $field->type ? type_list($typedStruct) : $typedStruct;
    }
}
