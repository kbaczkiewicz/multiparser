# Multiparser Usage Guide

## Overview

The **Multiparser** provides a complete data transformation pipeline.  
It validates, maps, and revalidates structured data according to declarative schema definitions.

The process consists of five main steps:

1. Build input and output schemas using `SchemaFactory`.
2. Validate input data against the input schema.
3. Map data from input to output structure using `MappingDefinition`.
4. Validate mapped data against the output schema.
5. Return a `TypedResult` containing strongly-typed, validated data.

All of this is encapsulated in the `Parser` class, which can be instantiated via the `ParserFactory`.

---

## Creating a Parser Instance

A parser can be created through the `ParserFactory`:

```php
use Kbaczkiewicz\Multiparser\Factory\ParserFactory;

$parser = ParserFactory::create();
```

This factory automatically sets up all required dependencies:

- `FieldParser`
- `SchemaFactory`
- `Validator`
- `DataMapper` (with `FieldValueExtractor` and `DataAssigner`)

---

## Example 1: Simple Field Mapping

```php
use Kbaczkiewicz\Multiparser\MappingDefinition;

$data = [
    'id' => 1,
    'circuitName' => 'Monaco',
];

$inputSchema = [
    'id' => ['type' => 'int'],
    'circuitName' => ['type' => 'string'],
];

$mapping = new MappingDefinition([
    'id' => 'id',
    'circuitName' => 'venue',
]);

$outputSchema = [
    'id' => ['type' => 'int'],
    'venue' => ['type' => 'string'],
];

$result = $parser->parse($data, $inputSchema, $mapping, $outputSchema);

print_r($result->get());
```

**Output:**

```php
Array
(
    [id] => 1
    [venue] => Monaco
)
```

---

## Example 2: Mapping Nested Lists

```php
use Kbaczkiewicz\Multiparser\MappingDefinition;

$data = [
    'drivers' => [
        ['bio' => ['firstName' => 'Lewis', 'lastName' => 'Hamilton'], 'number' => 44],
        ['bio' => ['firstName' => 'George', 'lastName' => 'Russell'], 'number' => 63],
    ],
];

$inputSchema = [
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
];

$mapping = new MappingDefinition([
    'drivers.*.bio.firstName' => 'contestants.*.firstName',
    'drivers.*.bio.lastName'  => 'contestants.*.lastName',
    'drivers.*.number'        => 'contestants.*.number',
]);

$outputSchema = [
    'contestants' => [
        'type' => 'list',
        'elements' => [
            'firstName' => ['type' => 'string'],
            'lastName'  => ['type' => 'string'],
            'number'    => ['type' => 'int'],
        ],
    ],
];

$result = $parser->parse($data, $inputSchema, $mapping, $outputSchema);

print_r($result->get());
```

**Output:**

```php
Array
(
    [contestants] => Array
        (
            [0] => Array
                (
                    [firstName] => Lewis
                    [lastName] => Hamilton
                    [number] => 44
                )

            [1] => Array
                (
                    [firstName] => George
                    [lastName] => Russell
                    [number] => 63
                )
        )
)
```

---

## Handling Validation Errors

### Missing Keys

If required fields are missing in the input, the parser throws an `ExpectedKeysMissingError`:

```php
try {
    $parser->parse(
        ['circuitName' => 'Monaco'],
        ['id' => ['type' => 'int'], 'circuitName' => ['type' => 'string']],
        new MappingDefinition(['id' => 'id', 'circuitName' => 'venue']),
        ['id' => ['type' => 'int'], 'venue' => ['type' => 'string']]
    );
} catch (ExpectedKeysMissingError $e) {
    echo $e->getMessage();
}
```

### Invalid Output Types

If mapped data violates the output schema, a `DataDoesNotMatchSchemaError` is thrown:

```php
try {
    $parser->parse(
        ['drivers' => [['bio' => ['firstName' => 'Lewis', 'lastName' => 'Hamilton'], 'number' => 'forty-four']]],
        ['drivers' => ['type' => 'list', 'elements' => ['bio' => ['type' => 'struct', 'elements' => ['firstName' => ['type' => 'string'], 'lastName' => ['type' => 'string']]], 'number' => ['type' => 'string']]]],
        new MappingDefinition(['drivers.*.bio.firstName' => 'contestants.*.firstName', 'drivers.*.bio.lastName' => 'contestants.*.lastName', 'drivers.*.number' => 'contestants.*.number']),
        ['contestants' => ['type' => 'list', 'elements' => ['firstName' => ['type' => 'string'], 'lastName' => ['type' => 'string'], 'number' => ['type' => 'int']]]]
    );
} catch (DataDoesNotMatchSchemaError $e) {
    echo "Output validation failed.";
}
```

---

## Using TypedResult

`TypedResult` enforces schema validation at the moment of access via its `get()` method.

```php
use Kbaczkiewicz\Multiparser\TypedResult;
use Kbaczkiewicz\Multiparser\Schema\Builder\SchemaFactory;
use Kbaczkiewicz\Multiparser\Schema\Builder\FieldParser;

$schemaArray = [
    'id' => ['type' => 'int'],
    'venue' => ['type' => 'string'],
];

$schema = (new SchemaFactory(new FieldParser()))->build($schemaArray);
$result = new TypedResult(['id' => 1, 'venue' => 'Silverstone'], $schema);

$data = $result->get();
print_r($data);
```

If data violates the schema at runtime, an exception is thrown.

---

## Summary

The Multiparser provides a declarative, fail-fast approach to structured data transformation:

- Schemas are defined as simple arrays (e.g., stored in a database or JSON file).
- The parser validates data before and after mapping.
- The output is type-safe, validated, and ready for further processing.

By combining schema-based validation with declarative mapping, the Multiparser ensures data consistency and reliability across complex transformation pipelines.
