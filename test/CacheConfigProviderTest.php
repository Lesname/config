<?php

declare(strict_types=1);

namespace LesConfigTest;

use LesConfig\CacheConfigProvider;
use LesConfig\ConfigProvider;
use LesConfig\Exception\CacheWriteException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;

#[CoversClass(CacheConfigProvider::class)]
class CacheConfigProviderTest extends TestCase
{
    public function testWritesConfigOnCacheMissAndReadsItOnSubsequentCalls(): void
    {
        $filename = $this->createCacheFilename();
        $calls = 0;
        $provider = new class ($calls) implements ConfigProvider {
            public function __construct(private int &$calls)
            {
            }

            public function getConfig(): array
            {
                ++$this->calls;

                return ['value' => 'from-provider'];
            }
        };
        $cacheProvider = new CacheConfigProvider($provider, $filename);

        try {
            self::assertSame(['value' => 'from-provider'], $cacheProvider->getConfig());
            self::assertSame(['value' => 'from-provider'], $cacheProvider->getConfig());
            self::assertSame(1, $calls);
            self::assertFileExists($filename);
            self::assertStringStartsWith('<?php', file_get_contents($filename));
            self::assertSame(['value' => 'from-provider'], include $filename);
        } finally {
            if (is_file($filename)) {
                unlink($filename);
            }
        }
    }

    public function testReadsExistingCacheWithoutCallingProvider(): void
    {
        $filename = $this->createCacheFilename();
        $config = ['database' => ['port' => 3306], 'plugins' => ['first', 'second']];
        $this->writeCacheFile($filename, $config);
        $provider = new class implements ConfigProvider {
            public function getConfig(): array
            {
                throw new RuntimeException('The provider should not be called when the cache is valid.');
            }
        };

        try {
            self::assertSame($config, (new CacheConfigProvider($provider, $filename))->getConfig());
        } finally {
            unlink($filename);
        }
    }

    public function testCachesObjectsWithoutSetStateMethod(): void
    {
        $filename = $this->createCacheFilename();
        $calls = 0;
        $object = new CacheConfigProviderTestObject('from-provider');
        $object->next = $object;
        $provider = new class ($calls, $object) implements ConfigProvider {
            public function __construct(private int &$calls, private CacheConfigProviderTestObject $object)
            {
            }

            public function getConfig(): array
            {
                ++$this->calls;

                return ['first' => $this->object, 'nested' => ['second' => $this->object]];
            }
        };
        $cacheProvider = new CacheConfigProvider($provider, $filename);

        try {
            $config = $cacheProvider->getConfig();

            $cachedConfig = $cacheProvider->getConfig();

            self::assertSame($config['first'], $config['nested']['second']);
            self::assertSame('from-provider', $cachedConfig['first']->value);
            self::assertSame('private value', $cachedConfig['first']->privateValue());
            self::assertSame($cachedConfig['first'], $cachedConfig['nested']['second']);
            self::assertSame($cachedConfig['first'], $cachedConfig['first']->next);
            self::assertSame(1, $calls);
            self::assertStringNotContainsString('serialize(', file_get_contents($filename));
        } finally {
            if (is_file($filename)) {
                unlink($filename);
            }
        }
    }

    public function testReadsAnEmptyArrayFromCacheWithoutCallingProvider(): void
    {
        $filename = $this->createCacheFilename();
        $this->writeCacheFile($filename, []);
        $provider = new class implements ConfigProvider {
            public function getConfig(): array
            {
                throw new RuntimeException('The provider should not be called when the empty cache is valid.');
            }
        };

        try {
            self::assertSame([], (new CacheConfigProvider($provider, $filename))->getConfig());
        } finally {
            unlink($filename);
        }
    }

    public function testRebuildsInvalidCacheFile(): void
    {
        $filename = $this->createCacheFilename();
        file_put_contents($filename, '<?php return [;');
        $provider = new class implements ConfigProvider {
            public function getConfig(): array
            {
                return ['value' => 'rebuilt'];
            }
        };
        $cacheProvider = new CacheConfigProvider($provider, $filename);

        try {
            self::assertSame(['value' => 'rebuilt'], $cacheProvider->getConfig());
            self::assertSame(['value' => 'rebuilt'], include $filename);
        } finally {
            unlink($filename);
        }
    }

    public function testRebuildsCacheFileThatDoesNotReturnAnArray(): void
    {
        $filename = $this->createCacheFilename();
        file_put_contents($filename, "<?php\n\nreturn 'invalid';\n");
        $provider = new class implements ConfigProvider {
            public function getConfig(): array
            {
                return ['value' => 'rebuilt'];
            }
        };
        $cacheProvider = new CacheConfigProvider($provider, $filename);

        try {
            self::assertSame(['value' => 'rebuilt'], $cacheProvider->getConfig());
            self::assertSame(['value' => 'rebuilt'], include $filename);
        } finally {
            unlink($filename);
        }
    }

    public function testThrowsWhenCacheFileCannotBeWritten(): void
    {
        $filename = $this->createCacheFilename();
        mkdir($filename);
        $provider = new class implements ConfigProvider {
            public function getConfig(): array
            {
                return ['value' => 'uncached'];
            }
        };

        try {
            $this->expectException(CacheWriteException::class);
            $this->expectExceptionMessage(sprintf('Unable to write config cache file "%s".', $filename));

            (new CacheConfigProvider($provider, $filename))->getConfig();
        } finally {
            rmdir($filename);
        }
    }

    public function testThrowsWhenCacheDirectoryIsNotWritable(): void
    {
        $directory = $this->createCacheFilename();
        $provider = new class implements ConfigProvider {
            public function getConfig(): array
            {
                throw new RuntimeException('The provider should not be called when the cache directory is not writable.');
            }
        };

        $this->expectException(CacheWriteException::class);
        $this->expectExceptionMessage(sprintf('Unable to write config cache file "%s".', $directory . '/config.php'));

        (new CacheConfigProvider($provider, $directory . '/config.php'))->getConfig();
    }

    private function createCacheFilename(): string
    {
        return sys_get_temp_dir() . '/les-config-cache-' . bin2hex(random_bytes(8));
    }

    /**
     * @param array<array-key, mixed> $config
     */
    private function writeCacheFile(string $filename, array $config): void
    {
        file_put_contents($filename, "<?php\n\nreturn " . var_export($config, true) . ";\n");
    }
}
