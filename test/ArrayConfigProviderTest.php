<?php

declare(strict_types=1);

namespace LesConfigTest;

use LesConfig\ArrayConfigProvider;
use PHPUnit\Framework\TestCase;

class ArrayConfigProviderTest extends TestCase
{
    public function testReturnsConfigPassedToConstructor(): void
    {
        $config = [
            'database' => [
                'host' => 'localhost',
                'port' => 3306,
            ],
            'plugins' => ['first', 'second'],
        ];

        self::assertSame($config, (new ArrayConfigProvider($config))->getConfig());
    }
}
