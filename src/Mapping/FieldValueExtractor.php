<?php

declare(strict_types=1);

namespace Kbaczkiewicz\Multiparser\Mapping;

use Kbaczkiewicz\Multiparser\Mapping\Exception\MissingSourcePathError;
use Kbaczkiewicz\Multiparser\Mapping\Exception\UnexpectedEmptyListError;
use Kbaczkiewicz\Multiparser\Mapping\Exception\UnexpectedStructureError;

final class FieldValueExtractor
{
    public function extract(array $data, string $path): mixed
    {
        $segments = explode('.', $path);
        return $this->resolve($data, $segments, $path);
    }

    private function resolve(mixed $data, array $segments, string $originalPath): mixed
    {
        if (!is_array($data)) {
            throw new UnexpectedStructureError($originalPath, gettype($data));
        }

        $key = array_shift($segments);

        if ($key === '*') {
            if ([] === $data) {
                throw new UnexpectedEmptyListError($originalPath);
            }

            return array_map(
                function (mixed $item) use ($originalPath, $segments) {
                    return $this->resolve($item, $segments, $originalPath);
                },
                $data
            );
        }

        if (!array_key_exists($key, $data)) {
            throw new MissingSourcePathError($originalPath);
        }

        $value = $data[$key];
        if (empty($segments)) {
            return $value;
        }

        return $this->resolve($value, $segments, $originalPath);
    }
}
