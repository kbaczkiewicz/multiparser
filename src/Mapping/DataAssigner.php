<?php

declare(strict_types=1);

namespace Kbaczkiewicz\Multiparser\Mapping;


final readonly class DataAssigner
{
    public function assign(array &$data, string $path, mixed $value): void
    {
        if (is_array($value) && str_contains($path, '.*.')) {
            foreach ($value as $index => $item) {
                $this->assignByPath($data, str_replace('.*.', ".{$index}.", $path), $item);
            }
            return;
        }

        $this->assignByPath($data, $path, $value);
    }

    private function assignByPath(array &$data, string $path, mixed $value): void
    {
        $segments = explode('.', $path);
        $cursor =& $data;

        foreach ($segments as $segment) {
            if (!isset($cursor[$segment]) || !is_array($cursor[$segment])) {
                $cursor[$segment] = [];
            }
            $cursor =& $cursor[$segment];
        }

        $cursor = $value;
    }
}
