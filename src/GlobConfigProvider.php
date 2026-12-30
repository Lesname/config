<?php

declare(strict_types=1);

namespace LesConfig;

use LesConfig\Exception\InvalidFileException;
use LesConfig\Exception\InvalidPatternException;

final class GlobConfigProvider extends AbstractConfigAggregator implements ConfigProvider
{
    public function __construct(private readonly string $pattern)
    {}

    /**
     * @return array<array-key, mixed>
     */
    #[\Override]
    public function getConfig(): array
    {
        $files = glob($this->pattern);

        if ($files === false) {
            throw new InvalidPatternException($this->pattern);
        }

        $config = [];

        foreach ($files as $file) {
            /** @psalm-suppress UnresolvableInclude Config files are selected dynamically by the glob pattern. */
            $fileConfig = include $file;

            if (!is_array($fileConfig)) {
                throw new InvalidFileException($file);
            }

            $config = $this->mergeConfig($config, $fileConfig);
        }

        return $config;
    }
}
