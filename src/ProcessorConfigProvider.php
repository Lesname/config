<?php

declare(strict_types=1);

namespace LesConfig;

use LesConfig\Processor\Processor;

final class ProcessorConfigProvider implements ConfigProvider
{
    /**
     * @param non-empty-list<Processor|callable(array<array-key, mixed>): array<array-key, mixed>> $processors
     */
    public function __construct(
        private readonly ConfigProvider $provider,
        private readonly array $processors,
    ) {
    }

    /**
     * @return array<array-key, mixed>
     */
    #[\Override]
    public function getConfig(): array
    {
        $config = $this->provider->getConfig();

        foreach ($this->processors as $processor) {
            $config = $processor instanceof Processor
                ? $processor->process($config)
                : $processor($config);
        }

        return $config;
    }
}
