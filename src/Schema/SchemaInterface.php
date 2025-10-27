<?php

declare(strict_types=1);

namespace Kbaczkiewicz\Multiparser\Schema;

interface SchemaInterface
{
    public function getName(): string;
    public function getDefinition(): array;
    public function typed(): mixed;
}