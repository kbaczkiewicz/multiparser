<?php

declare(strict_types=1);

namespace Tests\Kbaczkiewicz\Multiparser\Unit\Schema\Builder;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\DataProvider;
use Kbaczkiewicz\Multiparser\Schema\Builder\Exception\IncorrectFieldTypeError;
use Kbaczkiewicz\Multiparser\Schema\Builder\SchemaFactory;
use Kbaczkiewicz\Multiparser\Schema\Field;
use Kbaczkiewicz\Multiparser\Schema\FieldType;
use Kbaczkiewicz\Multiparser\Schema\Schema;
use Kbaczkiewicz\Multiparser\Schema\ComplexField;
use Kbaczkiewicz\Multiparser\Schema\Builder\Exception\FieldTypeMissingError;
use Kbaczkiewicz\Multiparser\Schema\Builder\Exception\EmptyComplexFieldElementsListError;
use Kbaczkiewicz\Multiparser\Schema\Builder\FieldParser;
use Generator;

final class SchemaFactoryTest extends TestCase
{
    private SchemaFactory $schemaFactory;

    protected function setUp(): void
    {
        $this->schemaFactory = new SchemaFactory(new FieldParser());
    }

    public static function provideCorrectSchemaWithSimpleFields(): Generator
    {
        yield [
            [
                'id' => ['type' => 'string'],
                'name' => ['type' => 'string'],
                'age' => ['type' => 'int'],
            ],
            new Schema(
                [
                    new Field('id', FieldType::String),
                    new Field('name', FieldType::String),
                    new Field('age', FieldType::Int)
                ]
            )
        ];
    }

    #[Test]
    #[DataProvider('provideCorrectSchemaWithSimpleFields')]
    public function it_creates_simple_fields_correctly(array $rawSchema, Schema $expected): void
    {
        $schema = $this->schemaFactory->build($rawSchema);
        self::assertEquals($expected, $schema);
    }

    public static function provideCorrectSchemaWithComplexFields(): Generator
    {
        yield [
            [
                'id' => ['type' => 'string'],
                'drivers' => [
                    'type' => 'list',
                    'elements' => [
                        'name' => ['type' => 'string'],
                        'surname' => ['type' => 'string'],
                        'number' => ['type' => 'int'],
                    ],
                ],
                'sessionTimes' => [
                    'type' => 'struct',
                    'elements' => [
                        'q1' => ['type' => 'datetime'],
                        'q2' => ['type' => 'datetime'],
                    ],
                ],
            ],
            new Schema(
                [
                    new Field('id', FieldType::String),
                    new ComplexField(
                        'drivers',
                        FieldType::List,
                        [
                            new Field('name', FieldType::String),
                            new Field('surname', FieldType::String),
                            new Field('number', FieldType::Int),
                        ]
                    ),
                    new ComplexField(
                        'sessionTimes',
                        FieldType::Struct,
                        [
                            new Field('q1', FieldType::DateTime),
                            new Field('q2', FieldType::DateTime),
                        ]
                    ),
                ]
            )
        ];
    }

    #[Test]
    #[DataProvider('provideCorrectSchemaWithComplexFields')]
    public function it_creates_complex_fields_correctly(array $rawSchema, Schema $expected): void
    {
        $schema = $this->schemaFactory->build($rawSchema);
        self::assertEquals($expected, $schema);
    }

    public static function provideSchemaWithMissingFieldType(): Generator
    {
        yield 'missing type in simple field' => [
            [
                'id' => ['type' => 'string'],
                'name' => [],
            ],
        ];

        yield 'missing type in nested element' => [
            [
                'drivers' => [
                    'type' => 'list',
                    'elements' => [
                        'name' => ['type' => 'string'],
                        'surname' => [],
                    ],
                ],
            ],
        ];
    }

    #[Test]
    #[DataProvider('provideSchemaWithMissingFieldType')]
    public function it_throws_field_type_missing_error(array $schema)
    {
        $this->expectException(FieldTypeMissingError::class);
        $this->schemaFactory->build($schema);
    }

    public static function provideSchemaWithIncorrectFieldType(): Generator
    {
        yield 'invalid simple type' => [
            [
                'id' => ['type' => 'strang'],
            ],
        ];

        yield 'invalid nested type' => [
            [
                'drivers' => [
                    'type' => 'list',
                    'elements' => [
                        'name' => ['type' => 'string'],
                        'speed' => ['type' => 'numberz'],
                    ],
                ],
            ],
        ];
    }

    #[Test]
    #[DataProvider('provideSchemaWithIncorrectFieldType')]
    public function it_throws_incorrect_field_type_error(array $schema)
    {
        $this->expectException(IncorrectFieldTypeError::class);
        $this->schemaFactory->build($schema);
    }

    public static function provideSchemaWithEmptyComplexField(): Generator
    {
        yield 'empty list elements' => [
            [
                'drivers' => [
                    'type' => 'list',
                    'elements' => [],
                ],
            ],
        ];

        yield 'empty struct elements' => [
            [
                'sessionTimes' => [
                    'type' => 'struct',
                    'elements' => [],
                ],
            ],
        ];
    }

    #[Test]
    #[DataProvider('provideSchemaWithEmptyComplexField')]
    public function it_throws_empty_complex_field_elements_list_error(array $schema)
    {
        $this->expectException(EmptyComplexFieldElementsListError::class);
        $this->schemaFactory->build($schema);
    }
}