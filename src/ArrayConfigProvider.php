<?php

declare(strict_types=1);

namespace LesConfig;

final class ArrayConfigProvider implements ConfigProvider
{
    /**
     * @param array<array-key, mixed> $config
     */
    public function __construct(private readonly array $config)
    {
    }

    /**
     * @return array<array-key, mixed>
     */
    #[\Override]
    public function getConfig(): array
    {
        return $this->config;
    }
}
