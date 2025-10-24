# Dynamic Data Mapping Service

> Automated, type-safe schema transformation engine built with [Flow PHP](https://flow-php.com)  
> Transforms any provider’s payload into internal data structures using business-defined schemas and mappings.

---

## Overview

The **Dynamic Data Mapping Service** automates the transformation of external API data into our internal ecosystem.  
It replaces manual DTO creation and hardcoded mapping logic with **schema-driven mappings** that can be defined and versioned by non-technical users (e.g., business or integration analysts).

---

## Problem Statement

Each integration with an external provider currently requires:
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

1. Loads **input** and **output schemas** from the database.
2. Applies **mapping rules** defined by business users.
3. Transforms provider data into internal format dynamically.
4. Ensures **runtime validation** and **compile-time type safety**.
5. Allows adding new providers or sports **without writing new PHP code**.

---

## Core Architecture

Each mapping entry is uniquely identified by:

| Parameter | Description |
|------------|-------------|
| `sport_id` | Identifier for the sport (e.g. `F1`, `Football`) |
| `provider_id` | External data source (e.g. `officialf1timingswebsite.com`) |
| `input_schema` | Structure and types of the incoming payload |
| `output_schema` | Structure and types of our internal model |
| `mapping_definition` | Field-to-field rules describing how to map input → output |

All of the above are stored in the database and loaded dynamically at runtime.

---

## Example

### Input Schema (`inSchema`)

```json
{
  "id": {"type":  "string"},
  "circuitName": {"type": "string"},
  "raceName": {"type": "string"},
  "drivers": {"type": "list", "elements": {"name": {"type": "string"}, "surname": {"type": "string"}, "number": {"type": "int"}}},
  "sessionTimes": {"type": "struct", "elements": {"q1": {"type": "datetime"}, "q2": {"type": "datetime"}, "q3": {"type": "datetime"}}}
}
```

### Output Mapping (`outMapping`)

```json
{
  "id": {"ref": "id"},
  "venue": {"ref": "circuitName"},
  "eventName": "raceName",
}
```

### Example Input Payload

```json
{
  "id": 17,
  "circuitName": "Silverstone",
  "raceName": "British Grand Prix",
  "drivers": [
    { "name": "Lewis", "surname": "Hamilton", "number": 44 },
    { "name": "Lando", "surname": "Norris", "number": 4 }
  ]
}
```

### Expected Output

```json
{
  "id": 17,
  "venue": "Silverstone",
  "eventName": "British Grand Prix",
  "participants": [
    { "name": "Lewis", "lastName": "Hamilton", "lineupNumber": 44 },
    { "name": "Lando", "lastName": "Norris", "lineupNumber": 4 }
  ]
}
```

---

## Implementation (Simplified Example)

tbd

---

## Requirements

| Category | Requirement |
|-----------|--------------|
| Functional | System must accept arbitrary input JSON and transform it based on stored schema and mapping. |
| | Schemas and mappings must be stored in the database and versioned. |
| | Mapping logic must support nested and array structures (`.*.` syntax). |
| Validation | Input and output must be validated against schema definitions. |
| Type Safety | The transformation result must be statically verifiable (PHPStan compatible). |
| Extensibility | New transformations (e.g., computed fields) should be pluggable. |
| Performance | Transformation should operate efficiently on batch payloads (ETL-ready). |
| Maintainability | Mappings and schemas should be editable without code changes. |

---

## Future Extensions

- Schema editor UI for business users.
- Versioning and rollback of schemas.
- Computed fields (e.g. `fullName = drivers.*.name + " " + drivers.*.surname`).
- ETL integration for large-scale data transformations.
- Caching layer for precompiled mappers.

---

## Success Criteria

- Developers no longer write manual DTO mappers.
- Business users can update mappings without code deployment.
- Each transformation is type-safe, validated, and PHPStan-clean.
- Service can process new provider data by updating schema entries only.
- End-to-end latency under 100ms per payload.

---

## Glossary

| Term | Description |
|------|--------------|
| Schema | Definition of data structure and types. |
| Mapping | Field-to-field transformation rules between schemas. |
| Flow PHP | Open-source library used to build typed transformations. |
| DTO | Data Transfer Object — previously hardcoded, now replaced by schema-based mappings. |
