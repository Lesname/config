<?php

declare(strict_types=1);

namespace LesConfigTest;

use LesConfig\Exception\ConfigException;
use LesConfig\Exception\InvalidFileException;
use LesConfig\GlobConfigProvider;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(GlobConfigProvider::class)]
class GlobConfigProviderTest extends TestCase
{
    public function testLoadsAndMergesMatchingConfigFiles(): void
    {
        $directory = sys_get_temp_dir() . '/les-config-' . bin2hex(random_bytes(8));
        mkdir($directory);

        try {
            $provider = new GlobConfigProvider($directory . '/*.php');
            self::assertSame([], $provider->getConfig());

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

    public function testThrowsInvalidConfigExceptionWhenConfigFileDoesNotReturnArray(): void
    {
        $directory = sys_get_temp_dir() . '/les-config-' . bin2hex(random_bytes(8));
        mkdir($directory);
        $file = $directory . '/invalid.php';

        try {
            file_put_contents($file, '<?php return "invalid";');

            $this->expectException(InvalidFileException::class);

            try {
                (new GlobConfigProvider($directory . '/*.php'))->getConfig();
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
