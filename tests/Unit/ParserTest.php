<?php

declare(strict_types=1);

namespace Tests\Kbaczkiewicz\Multiparser;

use Kbaczkiewicz\Multiparser\Mapping\DataMapper;
use Kbaczkiewicz\Multiparser\Mapping\DataAssigner;
use Kbaczkiewicz\Multiparser\Mapping\FieldValueExtractor;
use Kbaczkiewicz\Multiparser\MappingDefinition;
use Kbaczkiewicz\Multiparser\Parser;
use Kbaczkiewicz\Multiparser\Schema\Builder\FieldParser;
use Kbaczkiewicz\Multiparser\Schema\Builder\SchemaFactory;
use Kbaczkiewicz\Multiparser\TypedResult;
use Kbaczkiewicz\Multiparser\Validation\Validator;
use Kbaczkiewicz\Multiparser\Validation\Exception\DataDoesNotMatchSchemaError;
use Kbaczkiewicz\Multiparser\Validation\Exception\ExpectedKeysMissingError;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ParserTest extends TestCase
{
    private Parser $parser;

    protected function setUp(): void
    {
        $schemaFactory = new SchemaFactory(new FieldParser());
        $validator = new Validator();
        $mapper = new DataMapper(new FieldValueExtractor(), new DataAssigner());
        $this->parser = new Parser($schemaFactory, $validator, $mapper);
    }

    public static function provideValidSimpleMapping(): \Generator
    {
        yield [
            'data' => ['id' => 1, 'circuitName' => 'Monaco'],
            'inputSchema' => [
                'id' => ['type' => 'int'],
                'circuitName' => ['type' => 'string'],
            ],
            'mapping' => new MappingDefinition([
                'id' => 'id',
                'circuitName' => 'venue',
            ]),
            'outputSchema' => [
                'id' => ['type' => 'int'],
                'venue' => ['type' => 'string'],
            ],
            'expected' => [
                'id' => 1,
                'venue' => 'Monaco',
            ],
        ];
    }

    #[Test]
    #[DataProvider('provideValidSimpleMapping')]
    public function it_maps_and_validates_simple_data_correctly(
        array $data,
        array $inputSchema,
        MappingDefinition $mapping,
        array $outputSchema,
        array $expected
    ): void {
        $result = $this->parser->parse($data, $inputSchema, $mapping, $outputSchema);

        self::assertSame($expected, $result->get());
    }

    public static function provideListMapping(): \Generator
    {
        yield [
            'data' => [
                'drivers' => [
                    ['bio' => ['firstName' => 'Lewis', 'lastName' => 'Hamilton'], 'number' => 44],
                    ['bio' => ['firstName' => 'George', 'lastName' => 'Russell'], 'number' => 63],
                ],
            ],
            'inputSchema' => [
                'drivers' => [
                    'type' => 'list',
                    'elements' => [
                        'bio' => [
                            'type' => 'struct',
                            'elements' => [
                                'firstName' => ['type' => 'string'],
                                'lastName'  => ['type' => 'string'],
                            ],
                        ],
                        'number' => ['type' => 'int'],
                    ],
                ],
            ],
            'mapping' => new MappingDefinition([
                'drivers.*.bio.firstName' => 'contestants.*.firstName',
                'drivers.*.bio.lastName'  => 'contestants.*.lastName',
                'drivers.*.number'        => 'contestants.*.number',
            ]),
            'outputSchema' => [
                'contestants' => [
                    'type' => 'list',
                    'elements' => [
                        'firstName' => ['type' => 'string'],
                        'lastName'  => ['type' => 'string'],
                        'number'    => ['type' => 'int'],
                    ],
                ],
            ],
            'expected' => [
                'contestants' => [
                    ['firstName' => 'Lewis', 'lastName' => 'Hamilton', 'number' => 44],
                    ['firstName' => 'George', 'lastName' => 'Russell', 'number' => 63],
                ],
            ],
        ];
    }

    #[Test]
    #[DataProvider('provideListMapping')]
    public function it_maps_and_validates_list_of_structs_correctly(
        array $data,
        array $inputSchema,
        MappingDefinition $mapping,
        array $outputSchema,
        array $expected
    ): void {
        $result = $this->parser->parse($data, $inputSchema, $mapping, $outputSchema);

        self::assertSame($expected, $result->get());
    }

    public static function provideMissingKeys(): \Generator
    {
        yield [
            'data' => ['circuitName' => 'Monaco'],
            'inputSchema' => [
                'id' => ['type' => 'int'],
                'circuitName' => ['type' => 'string'],
            ],
            'mapping' => new MappingDefinition([
                'id' => 'id',
                'circuitName' => 'venue',
            ]),
            'outputSchema' => [
                'id' => ['type' => 'int'],
                'venue' => ['type' => 'string'],
            ],
        ];
    }

    #[Test]
    #[DataProvider('provideMissingKeys')]
    public function it_throws_error_when_input_data_is_missing_required_fields(
        array $data,
        array $inputSchema,
        MappingDefinition $mapping,
        array $outputSchema
    ): void {
        $this->expectException(ExpectedKeysMissingError::class);
        $this->parser->parse($data, $inputSchema, $mapping, $outputSchema);
    }

    public static function provideInvalidOutputTypes(): \Generator
    {
        yield [
            'data' => [
                'drivers' => [
                    ['bio' => ['firstName' => 'Lewis', 'lastName' => 'Hamilton'], 'number' => 'forty-four'],
                ],
            ],
            'inputSchema' => [
                'drivers' => [
                    'type' => 'list',
                    'elements' => [
                        'bio' => [
                            'type' => 'struct',
                            'elements' => [
                                'firstName' => ['type' => 'string'],
                                'lastName'  => ['type' => 'string'],
                            ],
                        ],
                        'number' => ['type' => 'string'], // allowed in input
                    ],
                ],
            ],
            'mapping' => new MappingDefinition([
                'drivers.*.bio.firstName' => 'contestants.*.firstName',
                'drivers.*.bio.lastName'  => 'contestants.*.lastName',
                'drivers.*.number'        => 'contestants.*.number',
            ]),
            'outputSchema' => [
                'contestants' => [
                    'type' => 'list',
                    'elements' => [
                        'firstName' => ['type' => 'string'],
                        'lastName'  => ['type' => 'string'],
                        'number'    => ['type' => 'int'], // stricter type
                    ],
                ],
            ],
        ];
    }

    #[Test]
    #[DataProvider('provideInvalidOutputTypes')]
    public function it_throws_error_when_mapped_output_does_not_match_output_schema(
        array $data,
        array $inputSchema,
        MappingDefinition $mapping,
        array $outputSchema
    ): void {
        $this->expectException(DataDoesNotMatchSchemaError::class);
        $this->parser->parse($data, $inputSchema, $mapping, $outputSchema);
    }

    public static function provideTypedResultAssertion(): \Generator
    {
        yield [
            'data' => ['id' => 1, 'venue' => 'Silverstone'],
            'schemaArray' => [
                'id' => ['type' => 'int'],
                'venue' => ['type' => 'string'],
            ],
        ];
    }

    #[Test]
    #[DataProvider('provideTypedResultAssertion')]
    public function it_asserts_data_against_schema_in_typed_result(array $data, array $schemaArray): void
    {
        $schema = new SchemaFactory(new FieldParser())->build($schemaArray);
        $result = new TypedResult($data, $schema);
        self::assertSame($data, $result->get());
    }
}
