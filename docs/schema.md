# Schema System Overview

## Purpose

This document describes the design and role of the **Schema** component in the Multiparser application.  
The Schema system defines the *structure* and *expected data types* of inputs and outputs that flow through the mapping pipeline.

---

## Design Principles

| Principle | Description |
|------------|-------------|
| **Declarative** | A schema describes data, it does not process it. |
| **Typed** | Every field explicitly declares its data type. |
| **Recursive** | Complex fields (lists, structs) can contain other fields. |
| **Composable** | Schemas can be built programmatically or loaded from JSON. |
| **Pure** | Schemas define shape, not validation rules or mapping logic. |

---

## Structure

A schema is a hierarchical definition of fields.

### Example (JSON form)

```json
{
  "id": { "type": "string" },
  "circuitName": { "type": "string" },
  "raceName": { "type": "string" },
  "drivers": {
    "type": "list",
    "elements": {
      "name": { "type": "string" },
      "surname": { "type": "string" },
      "number": { "type": "int" }
    }
  },
  "sessionTimes": {
    "type": "struct",
    "elements": {
      "q1": { "type": "datetime" },
      "q2": { "type": "datetime" },
      "q3": { "type": "datetime" }
    }
  }
}
```

---

## Core Classes

### `FieldType` (Enum)

Represents supported field data types.

```php
enum FieldType: string
{
    case String = "string";
    case Int = "int";
    case Bool = "bool";
    case DateTime = "datetime";
    case List = "list";
    case Struct = "struct";

    public function isSimple(): bool
    {
        return !in_array($this, [self::List, self::Struct]);
    }
}
```

### `Field`

Represents a **simple field** with a name and a primitive type.

```php
final readonly class Field
{
    public function __construct(
        public string $name,
        public FieldType $type
    ) {}
}
```

### `ComplexField`

Represents a **nested structure**, such as a list or struct, containing other fields.

```php
final readonly class ComplexField
{
    /**
     * @param array<int, Field|ComplexField> $elements
     */
    public function __construct(
        public string $name,
        public FieldType $type,
        public array $elements
    ) {}
}
```

### `Schema`

Defines a full schema, consisting of multiple fields (both simple and complex).

```php
final readonly class Schema
{
    /**
     * @param array<int, Field|ComplexField> $definition
     */
    public function __construct(public array $definition) {}
}
```

---

## Typed Representation

The `typed()` method converts a schema into a set of FlowPHP `Type` definitions for type narrowing and validation.

### Example Output (conceptually)

```php
[
  'id' => type_string(),
  'drivers' => type_list(
    type_structure([
      'name' => type_string(),
      'surname' => type_string(),
      'number' => type_integer(),
    ])
  ),
  'sessionTimes' => type_structure([
    'q1' => type_datetime(),
    'q2' => type_datetime(),
    'q3' => type_datetime(),
  ]),
]
```

---

## Example Flow

1. The raw schema JSON is parsed by `SchemaFactory`.
2. Each field is parsed into `Field` or `ComplexField` by `FieldParser`.
3. The `Schema` object represents the fully parsed structure.
4. The `typed()` method produces FlowPHP `Type` instances for runtime type narrowing.

---

## Summary

The **Schema** system provides a formal definition of data structures in Multiparser.  
It bridges declarative JSON schema descriptions with FlowPHP runtime types, enabling consistent data typing, introspection, and mapping.

---
