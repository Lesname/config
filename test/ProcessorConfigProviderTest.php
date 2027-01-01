<?php

declare(strict_types=1);

namespace LesConfigTest;

use LesConfig\ArrayConfigProvider;
use LesConfig\ConfigProvider;
use LesConfig\ProcessorConfigProvider;
use LesConfig\Processor\Processor;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ProcessorConfigProvider::class)]
class ProcessorConfigProviderTest extends TestCase
{
    public function testPassesConfigThroughProcessorsInOrder(): void
    {
        $provider = new ProcessorConfigProvider(
            new ArrayConfigProvider(['value' => 'initial']),
            [
                new class implements Processor {
                    public function process(array $config): array
                    {
                        return [...$config, 'first' => true];
                    }
                },
                static fn (array $config): array => [
                    ...$config,
                    'value' => $config['value'] . '-processed',
                    'second' => true,
                ],
            ],
        );

        self::assertSame(
            [
                'value' => 'initial-processed',
                'first' => true,
                'second' => true,
            ],
            $provider->getConfig(),
        );
    }

    public function testReturnsMainProviderConfigWhenProcessorLeavesItUnchanged(): void
    {
        $provider = new ProcessorConfigProvider(
            new ArrayConfigProvider(['value' => 'unchanged']),
            [static fn (array $config): array => $config],
        );

        self::assertSame(['value' => 'unchanged'], $provider->getConfig());
    }

    public function testGetsFreshConfigFromMainProviderForEachCall(): void
    {
        $calls = 0;
        $mainProvider = new class ($calls) implements ConfigProvider {
            public function __construct(private int &$calls)
            {
            }

            public function getConfig(): array
            {
                return ['call' => ++$this->calls];
            }
        };
        $provider = new ProcessorConfigProvider(
            $mainProvider,
            [static fn (array $config): array => $config],
        );

        self::assertSame(['call' => 1], $provider->getConfig());
        self::assertSame(['call' => 2], $provider->getConfig());
    }
}
