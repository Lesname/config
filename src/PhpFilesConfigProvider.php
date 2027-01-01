<?php

declare(strict_types=1);

namespace LesConfig;

use Closure;
use Generator;
use LesConfig\Exception\InvalidFileException;
use LesConfig\Exception\InvalidPatternException;

final class PhpFilesConfigProvider extends AbstractConfigProvider implements ConfigProvider
{
    /**
     * @param list<string>|callable(): list<string> $files
     */
    public function __construct(private readonly array|Closure $files)
    {}

    public static function fromGlob(string $pattern): self
    {
        return new self(
            static function () use ($pattern): array {
                $files = glob($pattern);

                if ($files === false) {
                    throw new InvalidPatternException($pattern);
                }

                return $files;
            },
        );
    }

    /**
     * @return array<array-key, mixed>
     *
     * @throws InvalidFileException
     * @throws InvalidPatternException
     */
    #[\Override]
    public function getConfig(): array
    {
        $config = [];

        $files = $this->files;

        if (is_callable($files)) {
            $files = $files();
        }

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
