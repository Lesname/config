<?php

declare(strict_types=1);

namespace LesConfig;

use LesConfig\Exception\CacheWriteException;
use Throwable;
use Symfony\Component\VarExporter\VarExporter;

final class CacheConfigProvider implements ConfigProvider
{
    public function __construct(
        private readonly ConfigProvider $provider,
        private readonly string $filename,
    ) {
    }

    /**
     * @return array<array-key, mixed>
     */
    #[\Override]
    public function getConfig(): array
    {
        if (is_file($this->filename)) {
            $config = null;

            try {
                /** @psalm-suppress MixedAssignment Cache data is validated as an array below. */
                $config = @include $this->filename;
            } catch (Throwable) {
            }

            if (is_array($config)) {
                return $config;
            }
        }

        if (!is_writable(dirname($this->filename))) {
            throw new CacheWriteException($this->filename);
        }

        $config = $this->provider->getConfig();
        $contents = "<?php\n\ndeclare(strict_types=1);\n\nreturn " . VarExporter::export($config) . ";\n";

        if (@file_put_contents($this->filename, $contents) !== strlen($contents)) {
            throw new CacheWriteException($this->filename);
        }

        return $config;
    }
}
