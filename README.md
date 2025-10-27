# Multiparser service

> Automated, type-safe schema transformation engine built with [Flow PHP](https://flow-php.com)  
> Transforms any provider’s payload into internal data structures using business-defined schemas and mappings.

---

## Overview

The **Multiparser service** automates the transformation of external API data into our internal ecosystem.  
It replaces manual DTO creation and hardcoded mapping logic with **schema-driven mappings** that can be defined and versioned by non-technical users (e.g., business or integration analysts).

---

## Problem Statement

Mapping data from many sources leads to dealing with unstructured data that almost always requires:
- Creating custom DTOs for each data shape.
- Writing manual transformation code between provider payloads and internal models.
- Maintaining many one-off mappers that are difficult to update or extend.

This leads to:
- High development cost for new providers
- Inconsistent validation and typing
- Tight coupling between provider data and domain models

---

## Objective

The goal is to build a **generic, type-safe mapping system** that:

1. Loads **input** and **output schemas**.
2. Applies **mapping rules**.
3. Transforms provider data into internal format dynamically.
4. Ensures **runtime validation** and **compile-time type safety**.

---

## Example

### Input Schema (`inSchema`)

```json

{
  "drivers": {
    "type": "list",
    "elements": {
      "bio": {
        "type": "struct",
        "elements": {
          "firstName": { "type": "string" },
          "lastName":  { "type": "string" }
        }
      },
      "number": { "type": "int" }
    }
  }
}

```

### Mapping definition

```json

{
  "drivers.*.bio.firstName": "contestants.*.firstName",
  "drivers.*.bio.lastName": "contestants.*.lastName",
  "drivers.*.number": "contestants.*.number"
}

```

### Output schema

```json
{
  "contestants": {
    "type": "list",
    "elements": {
      "firstName": { "type": "string" },
      "lastName":  { "type": "string" },
      "number":    { "type": "int" }
    }
  }
}
```

### Example Input Payload

```json
{
  "drivers": [
    {
      "bio": { "firstName": "Lewis", "lastName": "Hamilton" },
      "number": 44
    },
    {
      "bio": { "firstName": "George", "lastName": "Russell" },
      "number": 63
    }
  ]
}


```

### Expected Output

```json
{
  "contestants": [
    { "firstName": "Lewis", "lastName": "Hamilton", "number": 44 },
    { "firstName": "George", "lastName": "Russell", "number": 63 }
  ]
}

```

---

## Implementation (Simplified Example)

```php
use Kbaczkiewicz\Multiparser\Factory\ParserFactory;
use Kbaczkiewicz\Multiparser\MappingDefinition;

$parser = ParserFactory::create();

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

$mapping = new MappingDefinition([
    'drivers.*.bio.firstName' => 'contestants.*.firstName',
    'drivers.*.bio.lastName'  => 'contestants.*.lastName',
    'drivers.*.number'        => 'contestants.*.number',
]);

$result = $parser->parse($data, $inputSchema, $mapping, $outputSchema);

print_r($result->get());
```

---

## Requirements

| Category        | Requirement                                                                                  |
|-----------------|----------------------------------------------------------------------------------------------|
| Functional      | System must accept arbitrary input JSON and transform it based on stored schema and mapping. |
|                 | Mapping logic must support nested and array structures (`.*.` syntax).                       |
| Validation      | Input and output must be validated against schema definitions.                               |
| Type Safety     | The transformation result must be statically verifiable (PHPStan compatible).                |
| Extensibility   | New transformations (e.g., computed fields) should be pluggable.                             |
| Performance     | Transformation should operate efficiently on batch payloads (ETL-ready).                     |
| Maintainability | Mappings and schemas should be editable without code changes.                                |

---

## Future Extensions

- Schema editor UI for business users.
- Computed fields (e.g. `fullName = drivers.*.name + " " + drivers.*.surname`).
- ETL integration for large-scale data transformations.
- Caching layer for precompiled mappers.

---

## Glossary

| Term     | Description                                                                         |
|----------|-------------------------------------------------------------------------------------|
| Schema   | Definition of data structure and types.                                             |
| Mapping  | Field-to-field transformation rules between schemas.                                |
| Flow PHP | Open-source library used to build typed transformations.                            |
| DTO      | Data Transfer Object — previously hardcoded, now replaced by schema-based mappings. |
