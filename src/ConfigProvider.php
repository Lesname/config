<?php

declare(strict_types=1);

namespace LesConfig;

interface ConfigProvider
{
    /**
     * @return array<array-key, mixed>
     */
    public function getConfig(): array;
}
