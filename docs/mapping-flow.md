# 🧩 Mapping Flow Overview

## Purpose

This document describes the conceptual and runtime flow of the **Mapping Layer** in the Multiparser application.  
The mapping layer is a **pure data transformation process** — it converts structured data **A (input)** into structured data **B (output)**, based on **declarative mapping rules**.

It performs no validation, normalization, or type enforcement — these are handled in the Schema Layer.  
Its only goal is to move data **from one structure to another** in a deterministic and fail-fast manner.

---

## ⚙️ Components

### 1. `SchemaIn` — Input Schema
Describes the structure and expected types of the input data.  
Each field may be **simple** (`string`, `int`, `bool`, `datetime`) or **complex** (`list`, `struct`).

### 2. `SchemaOut` — Output Schema
Defines the structure of the desired output data.  
Used as a **blueprint** for validating or shaping the mapped result.

### 3. `MappingDefinition`
A declarative set of transformation rules that describe *where each value is read from* and *where it should go*.

```php
$inPath => $outPath
```

#### ✅ Example
```php
new MappingDefinition([
  'id' => 'id',
  'circuitName' => 'venue',
  'drivers.*.bio.firstName' => 'participants.*.firstName',
  'drivers.*.bio.lastName'  => 'participants.*.lastName',
  'drivers.*.number'        => 'participants.*.number',
]);
```

This means:
> Take each value from the **input path** on the left and assign it to the **output path** on the right.

---

## 🧠 Core Components

### 🧩 `FieldValueExtractor`
Reads values from nested associative arrays according to dot-based paths such as `drivers.*.bio.firstName`.

#### Features
- Supports nested structures (`.`)  
- Supports wildcards (`*`) — iterates over lists  
- Throws **fail-fast exceptions** when data is inconsistent:
  - `MissingSourcePathError` — if a key in the path doesn’t exist
  - `UnexpectedStructureError` — if a value expected to be an array isn’t

#### Example
```php
$extractor->extract($input, 'drivers.*.bio.firstName');
// → ['Lewis', 'George']
```

---

### 🧩 `DataAssigner`
Writes values into the output array according to the given path.  
It recursively constructs intermediate arrays and synchronizes list indices when wildcards are used.

#### Features
- Creates nested structures on the fly
- Expands wildcards (`.*.` → `.0.`, `.1.`, …)
- Handles empty lists gracefully
- Does **not** mutate input arrays — all writes go into `$output`

#### Example
```php
$assigner->assign($output, 'participants.0.firstName', 'Lewis');
```

---

### 🧩 `DataMapper`
Coordinates the mapping process.

```php
final readonly class DataMapper
{
    public function __construct(
        private FieldValueExtractor $extractor,
        private DataAssigner $assigner,
    ) {}

    public function map(MappingDefinition $definition, array $input): array
    {
        $output = [];

        foreach ($definition->rules as $inPath => $outPath) {
            $value = $this->extractor->extract($input, $inPath);
            $this->assigner->assign($output, $outPath, $value);
        }

        return $output;
    }
}
```

---

## 🚀 Mapping Flow (Step-by-Step)

1. **Iterate over mapping rules**
   ```php
   foreach ($definition->rules as $inPath => $outPath)
   ```

2. **Extract value from input**
   ```php
   $value = $extractor->extract($input, $inPath);
   ```
   - Traverses nested arrays using dot notation  
   - Handles wildcards (`*`) recursively  
   - Throws `MissingSourcePathError` if a key doesn’t exist  
   - Throws `UnexpectedStructureError` if structure is invalid
   - Throws `UnexpectedEmptyListError` if list under wildcards is empty

3. **Assign extracted value to output**
   ```php
   $assigner->assign($output, $outPath, $value);
   ```
   - Automatically expands wildcards  
   - Creates nested nodes when missing  
   - Preserves element indices  

4. **Repeat for all mapping rules**  
   Final result is a fully built output structure matching `SchemaOut`.

---

## 💣 Fail-Fast Error Handling

| Exception                  | Trigger                               | Example                                    |
|----------------------------|---------------------------------------|--------------------------------------------|
| `MissingSourcePathError`   | Source key does not exist in input    | Path `drivers.*.bio.age` not found         |
| `UnexpectedStructureError` | A node expected to be an array is not | `drivers` is a string instead of an array  |
| `UnexpectedEmptyListError` | A node expected to be an array empty  | `drivers.*` is empty                       |
| `MappingResolutionError`   | Base abstract for all mapping errors  | All mapping-related issues inherit from it |

These errors guarantee deterministic behaviour:  
> Invalid or inconsistent input structures never produce silent `null` values.

---

## 🧪 Testing Strategy

All tests follow `#[Test]` + `#[DataProvider]` structure.

| Category | Example |
|-----------|----------|
| ✅ Simple field | `'id' => 'id'` |
| ✅ Renamed field | `'circuitName' => 'venue'` |
| ✅ List field | `'drivers.*.bio.firstName' => 'participants.*.firstName'` |
| ✅ Struct mapping | `'sessionTimes.q1' => 'session.q1'` |
| ❌ Missing path | throws `MissingSourcePathError` |
| ❌ Invalid structure | throws `UnexpectedStructureError` |

---

## 🧩 Summary

The Mapping Layer translates data from **SchemaIn → SchemaOut** using declarative `MappingDefinition` rules.  
It relies on two simple primitives — **extract** and **assign** — ensuring pure, deterministic, and fail-fast data movement.

```mermaid
flowchart TD
    A[Input Data] -->|extract| B(FieldValueExtractor)
    B -->|value(s)| C(DataAssigner)
    C --> D[Output Data]
    A -.->|rules| E(MappingDefinition)
    E --> B
    E --> C
    style A fill:#e1f5fe,stroke:#0288d1
    style D fill:#f1f8e9,stroke:#689f38
    style E fill:#fff3e0,stroke:#f57c00
```
