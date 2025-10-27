<?php

declare(strict_types=1);

namespace Kbaczkiewicz\Multiparser;

use Kbaczkiewicz\Multiparser\Mapping\DataAssigner;
use Kbaczkiewicz\Multiparser\Mapping\DataMapper;
use Kbaczkiewicz\Multiparser\Mapping\FieldValueExtractor;
use Kbaczkiewicz\Multiparser\Schema\Builder\SchemaFactory;
use Kbaczkiewicz\Multiparser\Schema\Builder\FieldParser;
use Kbaczkiewicz\Multiparser\Validation\Validator;

final readonly class ParserFactory
{
    public static function create(): Parser
    {
        $fieldParser = new FieldParser();
        $schemaFactory = new SchemaFactory($fieldParser);
        $validator = new Validator();
        $mapper = new DataMapper(new FieldValueExtractor(), new DataAssigner());

        return new Parser($schemaFactory, $validator, $mapper);
    }
}
