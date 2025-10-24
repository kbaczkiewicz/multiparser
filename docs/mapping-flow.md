# Mapping Flow Overview

## Purpose

This document describes the conceptual flow of the **Mapping Layer** in the Multiparser application.  
The mapping layer is a pure data transformation process — it converts structured data **A** (input) into structured data **B** (output), based on declarative mapping rules.

---

## Components

### 1. Input Schema (`SchemaIn`)
Defines the structure and expected fields of the input data.  
Each field may be simple (`string`, `int`, etc.) or complex (`list`, `struct`).

### 2. Output Schema (`SchemaOut`)
Defines the structure of the desired output data.  
Used as the blueprint for the mapping result.

### 3. Mapping Definition (`MappingDefinition`)
A declarative list of transformation rules:
```php
$outPath => $inPath
```

Example:
```php
[
  'id' => 'id',
  'venue' => 'circuitName',
  'participants.*.firstName' => 'drivers.*.bio.firstName',
  'participants.*.lastName' => 'drivers.*.bio.lastName'
]
```

### 4. Field Value Extractor (`FieldValueExtractor`)
Reads values from the input data according to a path, such as `drivers.*.bio.firstName`.
- Handles nested structures (`.`)
- Supports wildcards (`*`) to extract arrays of values

Example:
```php
extract('drivers.*.bio.firstName') 
// → ['Lewis', 'George']
```

### 5. Data Assigner (`assignByPath`)
Builds the output structure dynamically using dot-based paths.
- Supports both static (`drivers.0.name`) and wildcard-expanded (`drivers.*.name`) paths
- Recursively constructs nested arrays

Example:
```php
assignByPath($output, 'participants.0.firstName', 'Lewis');
```

---

## Mapping Process

### Step-by-step flow

1. **Iterate over mapping rules**
   ```php
   foreach ($definition->rules as $outPath => $inPath)
   ```

2. **Extract input values**
   ```php
   $value = $extractor->extract($input, $inPath);
   ```

3. **Detect wildcard mappings**
   If the output path contains `.*.`, expand and synchronize array indices:
   ```php
   if (is_array($value) && str_contains($outPath, '.*.')) {
       foreach ($value as $index => $item) {
           $path = str_replace('.*.', ".{$index}.", $outPath);
           assignByPath($output, $path, $item);
       }
   } else {
       assignByPath($output, $outPath, $value);
   }
   ```

4. **Repeat for all rules**  
   Each extracted value is assigned to the corresponding output path.

---

## Example

### Input
```json
{
  "drivers": [
    { "bio": { "firstName": "Lewis", "lastName": "Hamilton" } },
    { "bio": { "firstName": "George", "lastName": "Russell" } }
  ]
}
```

### Mapping
```json
{
  "participants.*.firstName": "drivers.*.bio.firstName",
  "participants.*.lastName": "drivers.*.bio.lastName"
}
```

### Output
```json
{
  "participants": [
    { "firstName": "Lewis", "lastName": "Hamilton" },
    { "firstName": "George", "lastName": "Russell" }
  ]
}
```

---

## Key Principles

| Principle | Description |
|------------|-------------|
| **Declarative** | Mappings are configuration, not code. |
| **Structural** | Works recursively on complex fields (`list`, `struct`). |
| **Synchronous** | Wildcards (`*`) preserve element index alignment. |
| **Pure** | No validation, no type coercion, only data movement. |

---

## Summary

The Mapping Layer translates data from `SchemaIn` to `SchemaOut` by reading (`extract`) and assigning (`assignByPath`) values based on mapping rules.  
It operates on fully dynamic, nested data structures, preserving index relationships for lists and nested structs.
