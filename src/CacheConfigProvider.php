<?php

declare(strict_types=1);

namespace LesConfig;

use LesConfig\Exception\CacheWriteException;
use Throwable;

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
            throw new CacheWriteException(sprintf('Unable to write config cache file "%s".', $this->filename));
        }

        $config = $this->provider->getConfig();
        $contents = "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export($config, true) . ";\n";

        if (@file_put_contents($this->filename, $contents) !== strlen($contents)) {
            throw new CacheWriteException(sprintf('Unable to write config cache file "%s".', $this->filename));
        }

        return $config;
    }
}
