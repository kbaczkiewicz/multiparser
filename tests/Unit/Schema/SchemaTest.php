<?php

declare(strict_types=1);

namespace Tests\Kbaczkiewicz\Multiparser\Schema;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Kbaczkiewicz\Multiparser\Schema\Schema;
use Kbaczkiewicz\Multiparser\Schema\Field;
use Kbaczkiewicz\Multiparser\Schema\ComplexField;
use Kbaczkiewicz\Multiparser\Schema\FieldType;
use Flow\Types\Type;

final class SchemaTest extends TestCase
{
    public static function provideSimpleSchema(): \Generator
    {
        yield 'simple schema' => [
            new Schema([
                new Field('id', FieldType::String),
                new Field('age', FieldType::Int),
                new Field('active', FieldType::Bool),
            ]),
            [
                'id' => 'abc123',
                'age' => 30,
                'active' => true,
            ],
        ];
    }

    #[Test]
    #[DataProvider('provideSimpleSchema')]
    public function it_types_simple_fields_correctly(Schema $schema, array $passingData): void
    {
        $typed = $schema->typed()->data;

        $this->assertIsArray($typed);
        $this->assertCount(count($schema->definition), $typed);
        $this->assertContainsOnlyInstancesOf(Type::class, $typed);

        foreach ($passingData as $key => $value) {
            $this->assertTrue(
                $typed[$key]->isValid($value),
                sprintf('Value for field "%s" did not pass validation.', $key)
            );
        }
    }

    public static function provideSchemaWithList(): \Generator
    {
        yield 'list of drivers' => [
            new Schema([
                new ComplexField('drivers', FieldType::List, [
                    new Field('name', FieldType::String),
                    new Field('number', FieldType::Int),
                ]),
            ]),
            [
                'drivers' => [
                    ['name' => 'Lewis', 'number' => 44],
                    ['name' => 'Max', 'number' => 1],
                ],
            ],
        ];
    }

    #[Test]
    #[DataProvider('provideSchemaWithList')]
    public function it_types_list_fields_correctly(Schema $schema, array $passingData): void
    {
        $typed = $schema->typed()->data;

        $this->assertArrayHasKey('drivers', $typed);
        $this->assertInstanceOf(Type::class, $typed['drivers']);
        $this->assertTrue(
            $typed['drivers']->isValid($passingData['drivers']),
            'List field failed FlowPHP type validation.'
        );
    }

    public static function provideSchemaWithStruct(): \Generator
    {
        yield 'struct with times' => [
            new Schema([
                new ComplexField('sessionTimes', FieldType::Struct, [
                    new Field('q1', FieldType::String),
                    new Field('q2', FieldType::String),
                ]),
            ]),
            [
                'sessionTimes' => [
                    'q1' => '2025-10-23T10:00:00Z',
                    'q2' => '2025-10-23T10:30:00Z',
                ],
            ],
        ];
    }

    #[Test]
    #[DataProvider('provideSchemaWithStruct')]
    public function it_types_struct_fields_correctly(Schema $schema, array $passingData): void
    {
        $typed = $schema->typed()->data;

        $this->assertArrayHasKey('sessionTimes', $typed);
        $this->assertInstanceOf(Type::class, $typed['sessionTimes']);
        $this->assertTrue(
            $typed['sessionTimes']->isValid($passingData['sessionTimes']),
            'Struct field failed FlowPHP type validation.'
        );
    }

    public static function provideSchemaWithNestedStructAndList(): \Generator
    {
        yield 'nested struct and list' => [
            new Schema([
                new Field('raceName', FieldType::String),
                new ComplexField('drivers', FieldType::List, [
                    new Field('name', FieldType::String),
                    new Field('surname', FieldType::String),
                    new Field('number', FieldType::Int),
                ]),
                new ComplexField('sessionTimes', FieldType::Struct, [
                    new Field('q1', FieldType::String),
                    new Field('q2', FieldType::String),
                ]),
            ]),
            [
                'raceName' => 'Grand Prix Monaco',
                'drivers' => [
                    ['name' => 'Charles', 'surname' => 'Leclerc', 'number' => 16],
                    ['name' => 'Carlos', 'surname' => 'Sainz', 'number' => 55],
                ],
                'sessionTimes' => [
                    'q1' => '2025-10-23T10:00:00Z',
                    'q2' => '2025-10-23T11:00:00Z',
                ],
            ],
        ];
    }

    #[Test]
    #[DataProvider('provideSchemaWithNestedStructAndList')]
    public function it_types_nested_struct_and_list_correctly(Schema $schema, array $passingData): void
    {
        $typed = $schema->typed()->data;

        $this->assertCount(3, $typed);
        $this->assertContainsOnlyInstancesOf(Type::class, $typed);

        foreach ($passingData as $key => $value) {
            $this->assertTrue(
                $typed[$key]->isValid($value),
                sprintf('Value for field "%s" did not pass validation.', $key)
            );
        }
    }
}
