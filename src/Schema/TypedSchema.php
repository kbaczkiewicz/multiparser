<?php

declare(strict_types=1);

namespace Kbaczkiewicz\Multiparser\Schema;

use Flow\Types\Exception\InvalidTypeException;
use Flow\Types\Type;
use function Flow\Types\DSL\type_structure;

final readonly class TypedSchema
{
    /**
     * @param array<string, Type> $data
     */
    public function __construct(public array $data)
    {
    }

    /**
     * @param array<string, mixed> $data
     * @throws InvalidTypeException
     */
    public function assert(array $data): void
    {
        type_structure($this->data, allow_extra: true)->assert($data);
    }

    /**
     * @param array<string, mixed> $data
     * @return bool
     */
    public function isValid(array $data): bool
    {
        return type_structure($this->data, allow_extra: true)->isValid($data);
    }

    /**
     * @param array<string, mixed> $data
     * @return string[]
     */
    public function getMissingKeys(array $data): array
    {
        return array_keys(array_diff_key($this->data, $data));
    }
}
