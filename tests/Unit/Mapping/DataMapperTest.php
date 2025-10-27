<?php

declare(strict_types=1);

namespace Tests\Kbaczkiewicz\Multiparser\Mapping;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Kbaczkiewicz\Multiparser\Mapping\DataMapper;
use Kbaczkiewicz\Multiparser\Mapping\DataAssigner;
use Kbaczkiewicz\Multiparser\Mapping\Exception\MissingSourcePathError;
use Kbaczkiewicz\Multiparser\Mapping\Exception\UnexpectedEmptyListError;
use Kbaczkiewicz\Multiparser\Mapping\FieldValueExtractor;
use Kbaczkiewicz\Multiparser\Mapping\MappingDefinition;

final class DataMapperTest extends TestCase
{
    private DataMapper $mapper;

    protected function setUp(): void
    {
        $this->mapper = new DataMapper(
            new FieldValueExtractor(),
            new DataAssigner()
        );
    }

    public static function provideSimpleFieldMapping(): \Generator
    {
        yield [
            new MappingDefinition(['id' => 'id']),
            ['id' => 101],
            ['id' => 101],
        ];
    }

    #[Test]
    #[DataProvider('provideSimpleFieldMapping')]
    public function it_maps_simple_field_correctly(
        MappingDefinition $definition,
        array $input,
        array $expected
    ): void {
        $result = $this->mapper->map($definition, $input);
        self::assertSame($expected, $result);
    }

    public static function provideRenamedFieldMapping(): \Generator
    {
        yield [
            new MappingDefinition(['circuitName' => 'venue']),
            ['circuitName' => 'Monaco'],
            ['venue' => 'Monaco'],
        ];
    }

    #[Test]
    #[DataProvider('provideRenamedFieldMapping')]
    public function it_maps_field_with_different_name_correctly(
        MappingDefinition $definition,
        array $input,
        array $expected
    ): void {
        $result = $this->mapper->map($definition, $input);
        self::assertSame($expected, $result);
    }

    public static function provideListMapping(): \Generator
    {
        yield [
            new MappingDefinition([
                'drivers.*.bio.firstName' => 'participants.*.firstName',
            ]),
            [
                'drivers' => [
                    ['bio' => ['firstName' => 'Lewis']],
                    ['bio' => ['firstName' => 'George']],
                ],
            ],
            [
                'participants' => [
                    ['firstName' => 'Lewis'],
                    ['firstName' => 'George'],
                ],
            ],
        ];
    }

    #[Test]
    #[DataProvider('provideListMapping')]
    public function it_maps_list_of_simple_fields_correctly(
        MappingDefinition $definition,
        array $input,
        array $expected
    ): void {
        $result = $this->mapper->map($definition, $input);
        self::assertSame($expected, $result);
    }

    public static function provideListMappingWithMultipleFields(): \Generator
    {
        yield [
            new MappingDefinition([
                'drivers.*.bio.firstName' => 'participants.*.firstName',
                'drivers.*.bio.lastName'  => 'participants.*.lastName',
                'drivers.*.number'        => 'participants.*.number',
            ]),
            [
                'drivers' => [
                    ['bio' => ['firstName' => 'Lewis', 'lastName' => 'Hamilton'], 'number' => 44],
                    ['bio' => ['firstName' => 'George', 'lastName' => 'Russell'], 'number' => 63],
                ],
            ],
            [
                'participants' => [
                    ['firstName' => 'Lewis', 'lastName' => 'Hamilton', 'number' => 44],
                    ['firstName' => 'George', 'lastName' => 'Russell', 'number' => 63],
                ],
            ],
        ];
    }

    #[Test]
    #[DataProvider('provideListMappingWithMultipleFields')]
    public function it_maps_list_with_multiple_fields_correctly(
        MappingDefinition $definition,
        array $input,
        array $expected
    ): void {
        $result = $this->mapper->map($definition, $input);
        self::assertSame($expected, $result);
    }

    public static function provideStructMapping(): \Generator
    {
        yield [
            new MappingDefinition([
                'sessionTimes.q1' => 'session.q1',
                'sessionTimes.q2' => 'session.q2',
            ]),
            [
                'sessionTimes' => [
                    'q1' => '2025-10-23T10:00:00Z',
                    'q2' => '2025-10-23T11:00:00Z',
                ],
            ],
            [
                'session' => [
                    'q1' => '2025-10-23T10:00:00Z',
                    'q2' => '2025-10-23T11:00:00Z',
                ],
            ],
        ];
    }

    #[Test]
    #[DataProvider('provideStructMapping')]
    public function it_maps_struct_correctly(
        MappingDefinition $definition,
        array $input,
        array $expected
    ): void {
        $result = $this->mapper->map($definition, $input);
        self::assertSame($expected, $result);
    }

    public static function provideMissingPathInInput(): \Generator
    {
        yield [
            new MappingDefinition(['user.id' => 'id']),
            ['user' => []],
            [], // nie powinniśmy oczekiwać wartości, bo mapper rzuci exception
        ];
    }

    #[Test]
    #[DataProvider('provideMissingPathInInput')]
    public function it_throws_when_input_path_does_not_exist(
        MappingDefinition $definition,
        array $input,
        array $expected
    ): void {
        $this->expectException(MissingSourcePathError::class);
        $this->mapper->map($definition, $input);
    }

    public static function provideEmptyListInput(): \Generator
    {
        yield [
            new MappingDefinition(['drivers.*.bio.firstName' => 'participants.*.firstName']),
            ['drivers' => []],
        ];
    }

    #[Test]
    #[DataProvider('provideEmptyListInput')]
    public function it_throws_when_expected_list_has_no_elements(
        MappingDefinition $definition,
        array $input
    ): void {
        $this->expectException(UnexpectedEmptyListError::class);
        $this->mapper->map($definition, $input);
    }

    public static function provideNullValues(): \Generator
    {
        yield [
            new MappingDefinition(['user.id' => 'id']),
            ['user' => ['id' => null]],
            ['id' => null],
        ];
    }

    #[Test]
    #[DataProvider('provideNullValues')]
    public function it_preserves_null_values_during_mapping(
        MappingDefinition $definition,
        array $input,
        array $expected
    ): void {
        $result = $this->mapper->map($definition, $input);
        self::assertSame($expected, $result);
    }
}
