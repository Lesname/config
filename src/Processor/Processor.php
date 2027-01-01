<?php

declare(strict_types=1);

namespace LesConfig\Processor;

interface Processor
{
    /**
     * @param array<array-key, mixed> $config
     * @return array<array-key, mixed>
     */
    public function process(array $config): array;
}
