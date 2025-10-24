<?php

declare(strict_types=1);

namespace Statscore\Multiparser\Schema;

interface SchemaInterface
{
    public function getName(): string;
    public function getDefinition(): array;
    public function typed(): mixed;
}