<?php

declare(strict_types=1);

namespace LesConfig;

abstract class AbstractConfigProvider
{
    /**
     * @param array<array-key, mixed> $left
     * @param array<array-key, mixed> $right
     *
     * @return array<array-key, mixed>
     */
    protected function mergeConfig(array $left, array $right): array
    {
        if (array_is_list($left) && array_is_list($right)) {
            return [
                ...$left,
                ...$right,
            ];
        }

        /** @psalm-suppress MixedAssignment Config values intentionally support mixed values. */
        foreach ($right as $key => $value) {
            if (
                array_key_exists($key, $left)
                && is_array($left[$key])
                && is_array($value)
                && array_is_list($left[$key]) === array_is_list($value)
            ) {
                $left[$key] = $this->mergeConfig($left[$key], $value);

                continue;
            }

            $left[$key] = $value;
        }

        return $left;
    }
}
