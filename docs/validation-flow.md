# Validation Flow Overview

## Purpose

This document describes the **Validation Layer** of the Multiparser application.  
The validation layer is responsible for verifying that an associative array of data strictly conforms to a **TypedSchema** definition built on top of **FlowPHP Types**.

Unlike the Mapping Layer, which performs data transformation, the Validation Layer ensures **structural integrity** and **type correctness** before mapping or any further processing.

---

## Components

### 1. `TypedSchema`
A wrapper around FlowPHP's `type_structure()` that defines expected data types and enforces them at runtime.

#### Structure
```php
final readonly class TypedSchema
{
    /**
     * @param array<string, Type> $data
     */
    public function __construct(public array $data) {}

    public function isValid(array $data): bool
    {
        return type_structure($this->data)->isValid($data);
    }

    public function getMissingKeys(array $data): array
    {
        return array_diff(array_keys($this->data), array_keys($data));
    }
}
```

#### Key Responsibilities
| Method             | Purpose                                                         |
|--------------------|-----------------------------------------------------------------|
| `isValid()`        | Uses FlowPHP type definitions to verify data types recursively. |
| `getMissingKeys()` | Detects missing required keys in the input array.               |

---

### 2. `Validator`
Coordinates validation of input data against a given `TypedSchema`.  
Implements a **fail-fast** policy — throws descriptive exceptions as soon as inconsistencies are detected.

#### Implementation
```php
final readonly class Validator implements ValidatorInterface
{
    public function validate(array $data, TypedSchema $schema): void
    {
        $missingKeys = $schema->getMissingKeys($data);
        if (count($missingKeys) > 0) {
            throw new ExpectedKeysMissingError($missingKeys);
        }

        if (!$schema->isValid($data)) {
            throw new DataDoesNotMatchSchemaError();
        }
    }
}
```

#### Validation Flow
1. **Check for missing keys** → `ExpectedKeysMissingError`
2. **Check type compliance** → `DataDoesNotMatchSchemaError`
3. **Pass silently** if all keys and types match schema definitions.

---

## Error Handling

| Exception                     | Trigger              | Description                                                          |
|-------------------------------|----------------------|----------------------------------------------------------------------|
| `ExpectedKeysMissingError`    | Missing keys in data | Thrown when the input array lacks required fields defined in schema. |
| `DataDoesNotMatchSchemaError` | Type mismatch        | Thrown when the data structure exists but contains invalid types.    |

Both exceptions extend `\RuntimeException` and stop execution immediately — ensuring **fail-fast validation**.

---

---

## Summary

The Validation Layer acts as a **gatekeeper** before any mapping or persistence logic.  
It ensures that input data:

- Has **all required fields** (`getMissingKeys()`)
- Matches the **expected FlowPHP type structure**
- Fails **immediately and predictably** on any structural or type inconsistency

This approach guarantees that all subsequent layers (Mapping, Storage, Domain Logic) operate on **strongly-typed, validated input** — ensuring reliability and safety throughout the data pipeline.
