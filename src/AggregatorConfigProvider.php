<?php

declare(strict_types=1);

namespace LesConfig;

final class AggregatorConfigProvider extends AbstractConfigProvider implements ConfigProvider
{
    /**
     * @param non-empty-list<ConfigProvider|callable(): array<array-key, mixed>> $providers
     */
    public function __construct(private readonly array $providers)
    {}

    /**
     * @return array<array-key, mixed>
     */
    #[\Override]
    public function getConfig(): array
    {
        $config = [];

        foreach ($this->providers as $provider) {
            $providerConfig = $provider instanceof ConfigProvider
                ? $provider->getConfig()
                : $provider();

            $config = $this->mergeConfig($config, $providerConfig);
        }

        return $config;
    }
}
