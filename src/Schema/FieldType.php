<?php

declare(strict_types=1);

namespace Kbaczkiewicz\Multiparser\Schema;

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
