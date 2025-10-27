<?php

declare(strict_types=1);

namespace Tests\Kbaczkiewicz\Multiparser\Validation;

use Kbaczkiewicz\Multiparser\Schema\TypedSchema;
use Kbaczkiewicz\Multiparser\Validation\Exception\DataDoesNotMatchSchemaError;
use Kbaczkiewicz\Multiparser\Validation\Exception\ExpectedKeysMissingError;
use Kbaczkiewicz\Multiparser\Validation\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use function Flow\Types\DSL\type_string;
use function Flow\Types\DSL\type_integer;
use function Flow\Types\DSL\type_list;
use function Flow\Types\DSL\type_structure;

final class ValidatorTest extends TestCase
{
    private Validator $validator;

    protected function setUp(): void
    {
        $this->validator = new Validator();
    }

    public static function provideValidData(): \Generator
    {
        yield 'simple string and int' => [
            new TypedSchema([
                'name' => type_string(),
                'age'  => type_integer(),
            ]),
            ['name' => 'John', 'age' => 30],
        ];
    }

    #[Test]
    #[DataProvider('provideValidData')]
    public function it_validates_correct_data_without_errors(TypedSchema $schema, array $data): void
    {
        $this->validator->validate($data, $schema);
        self::assertTrue(true); // no exception = success
    }

    public static function provideMissingKeys(): \Generator
    {
        yield 'missing age key' => [
            new TypedSchema([
                'name' => type_string(),
                'age'  => type_integer(),
            ]),
            ['name' => 'Alice'],
            ['age'],
        ];

        yield 'missing both keys' => [
            new TypedSchema([
                'x' => type_integer(),
                'y' => type_integer(),
            ]),
            [],
            ['x', 'y'],
        ];
    }

    #[Test]
    #[DataProvider('provideMissingKeys')]
    public function it_throws_error_when_required_keys_are_missing(
        TypedSchema $schema,
        array $data,
        array $expectedMissing
    ): void {
        $this->expectException(ExpectedKeysMissingError::class);

        try {
            $this->validator->validate($data, $schema);
        } catch (ExpectedKeysMissingError $e) {
            foreach ($expectedMissing as $key) {
                self::assertStringContainsString($key, $e->getMessage());
            }
            throw $e;
        }
    }

    public static function provideInvalidTypes(): \Generator
    {
        yield 'int instead of string' => [
            new TypedSchema([
                'name' => type_string(),
                'age'  => type_integer(),
            ]),
            ['name' => 123, 'age' => 20],
        ];

        yield 'array instead of int' => [
            new TypedSchema([
                'points' => type_integer(),
            ]),
            ['points' => [1, 2, 3]],
        ];
    }

    #[Test]
    #[DataProvider('provideInvalidTypes')]
    public function it_throws_error_when_data_does_not_match_schema(
        TypedSchema $schema,
        array $data
    ): void {
        $this->expectException(DataDoesNotMatchSchemaError::class);
        $this->validator->validate($data, $schema);
    }

    // ✅ EDGE CASES

    public static function provideEdgeCases(): \Generator
    {
        yield 'extra keys are allowed' => [
            new TypedSchema(['id' => type_integer()]),
            ['id' => 1, 'extra' => 'ignored'],
        ];
    }

    #[Test]
    #[DataProvider('provideEdgeCases')]
    public function it_handles_edge_cases_correctly(TypedSchema $schema, array $data): void
    {
        $this->validator->validate($data, $schema);
        self::assertTrue(true);
    }

    // ✅ NESTED STRUCTS

    public static function provideNestedStructs(): \Generator
    {
        yield 'nested struct with valid types' => [
            new TypedSchema([
                'user' => type_structure([
                    'id' => type_integer(),
                    'profile' => type_structure([
                        'firstName' => type_string(),
                        'lastName'  => type_string(),
                    ]),
                ]),
            ]),
            [
                'user' => [
                    'id' => 10,
                    'profile' => [
                        'firstName' => 'Lewis',
                        'lastName' => 'Hamilton',
                    ],
                ],
            ],
        ];

        yield 'nested struct with wrong type inside' => [
            new TypedSchema([
                'user' => type_structure([
                    'id' => type_integer(),
                    'profile' => type_structure([
                        'firstName' => type_string(),
                        'lastName'  => type_string(),
                    ]),
                ]),
            ]),
            [
                'user' => [
                    'id' => 10,
                    'profile' => [
                        'firstName' => 123, // invalid type
                        'lastName' => 'Hamilton',
                    ],
                ],
            ],
        ];
    }

    #[Test]
    #[DataProvider('provideNestedStructs')]
    public function it_validates_nested_structures(
        TypedSchema $schema,
        array $data
    ): void {
        if (isset($data['user']['profile']['firstName']) && !is_string($data['user']['profile']['firstName'])) {
            $this->expectException(DataDoesNotMatchSchemaError::class);
        }

        $this->validator->validate($data, $schema);
        self::assertTrue(true);
    }

    // ✅ LISTS (ARRAYS OF STRUCTS)

    public static function provideListOfStructs(): \Generator
    {
        yield 'valid list of user structs' => [
            new TypedSchema([
                'users' => type_list(
                    type_structure([
                        'id' => type_integer(),
                        'name' => type_string(),
                    ])
                ),
            ]),
            [
                'users' => [
                    ['id' => 1, 'name' => 'Alice'],
                    ['id' => 2, 'name' => 'Bob'],
                ],
            ],
        ];

        yield 'invalid list with wrong element type' => [
            new TypedSchema([
                'users' => type_list(
                    type_structure([
                        'id' => type_integer(),
                        'name' => type_string(),
                    ])
                ),
            ]),
            [
                'users' => [
                    ['id' => 'one', 'name' => 'Alice'], // wrong id type
                ],
            ],
        ];
    }

    #[Test]
    #[DataProvider('provideListOfStructs')]
    public function it_validates_list_of_structs_correctly(
        TypedSchema $schema,
        array $data
    ): void {
        if (isset($data['users'][0]['id']) && !is_int($data['users'][0]['id'])) {
            $this->expectException(DataDoesNotMatchSchemaError::class);
        }

        $this->validator->validate($data, $schema);
        self::assertTrue(true);
    }
}
