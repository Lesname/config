<?php

declare(strict_types=1);

namespace LesConfig;

use LesConfig\Exception\InvalidFileException;
use LesConfig\Exception\InvalidPatternException;

final class PhpFilesConfigProvider extends AbstractConfigProvider implements ConfigProvider
{
    /**
     * @param list<string> $files
     */
    public function __construct(private readonly array $files)
    {}

    /**
     * @throws InvalidPatternException
     */
    public static function fromGlob(string $pattern): self
    {
        $files = glob($pattern);

        if ($files === false) {
            throw new InvalidPatternException($pattern);
        }

        return new self($files);
    }

    /**
     * @return array<array-key, mixed>
     *
     * @throws InvalidFileException
     */
    #[\Override]
    public function getConfig(): array
    {
        $config = [];

        foreach ($this->files as $file) {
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
