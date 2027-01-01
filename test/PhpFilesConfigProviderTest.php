<?php

declare(strict_types=1);

namespace LesConfigTest;

use LesConfig\Exception\ConfigException;
use LesConfig\Exception\InvalidFileException;
use LesConfig\PhpFilesConfigProvider;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(PhpFilesConfigProvider::class)]
class PhpFilesConfigProviderTest extends TestCase
{
    public function testLoadsAndMergesProvidedConfigFiles(): void
    {
        $directory = sys_get_temp_dir() . '/les-config-' . bin2hex(random_bytes(8));
        mkdir($directory);

        try {
            file_put_contents(
                $directory . '/01-base.php',
                <<<'PHP'
                <?php
                return [
                    'database' => ['host' => 'localhost'],
                    'plugins' => ['first'],
                ];
                PHP,
            );
            file_put_contents(
                $directory . '/02-overrides.php',
                <<<'PHP'
                <?php
                return [
                    'database' => ['port' => 3306],
                    'plugins' => ['second'],
                ];
                PHP,
            );

            $provider = new PhpFilesConfigProvider(
                [
                    $directory . '/01-base.php',
                    $directory . '/02-overrides.php',
                ],
            );

            self::assertSame(
                [
                    'database' => ['host' => 'localhost', 'port' => 3306],
                    'plugins' => ['first', 'second'],
                ],
                $provider->getConfig(),
            );
        } finally {
            unlink($directory . '/01-base.php');
            unlink($directory . '/02-overrides.php');
            rmdir($directory);
        }
    }

    public function testCreatesProviderFromGlobPattern(): void
    {
        $directory = sys_get_temp_dir() . '/les-config-' . bin2hex(random_bytes(8));
        mkdir($directory);
        $file = $directory . '/config.php';

        try {
            file_put_contents($file, "<?php\nreturn ['value' => 'from-file'];\n");

            self::assertSame(
                ['value' => 'from-file'],
                PhpFilesConfigProvider::fromGlob($directory . '/*.php')->getConfig(),
            );
        } finally {
            unlink($file);
            rmdir($directory);
        }
    }

    public function testGlobFactoryResolvesFilesWhenConfigIsLoaded(): void
    {
        $directory = sys_get_temp_dir() . '/les-config-' . bin2hex(random_bytes(8));
        mkdir($directory);
        $file = $directory . '/config.php';

        try {
            $provider = PhpFilesConfigProvider::fromGlob($directory . '/*.php');
            file_put_contents($file, "<?php\nreturn ['value' => 'added-later'];\n");

            self::assertSame(['value' => 'added-later'], $provider->getConfig());
            self::assertSame(['value' => 'added-later'], $provider->getConfig());
        } finally {
            if (is_file($file)) {
                unlink($file);
            }
            rmdir($directory);
        }
    }

    public function testThrowsInvalidConfigExceptionWhenConfigFileDoesNotReturnArray(): void
    {
        $directory = sys_get_temp_dir() . '/les-config-' . bin2hex(random_bytes(8));
        mkdir($directory);
        $file = $directory . '/invalid.php';

        try {
            file_put_contents($file, '<?php return "invalid";');

            $this->expectException(InvalidFileException::class);
            $this->expectExceptionMessage(sprintf('Config file "%s" must return an array.', $file));

            try {
                (new PhpFilesConfigProvider([$file]))->getConfig();
            } catch (InvalidFileException $exception) {
                self::assertInstanceOf(ConfigException::class, $exception);

                throw $exception;
            }
        } finally {
            unlink($file);
            rmdir($directory);
        }
    }
}
