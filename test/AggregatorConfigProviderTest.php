<?php

declare(strict_types=1);

namespace LesConfigTest;

use LesConfig\ConfigProvider;
use LesConfig\AggregatorConfigProvider;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(AggregatorConfigProvider::class)]
class AggregatorConfigProviderTest extends TestCase
{
    public function testMergesProvidersAndCallablesInOrder(): void
    {
        $provider = new class implements ConfigProvider {
            public function getConfig(): array
            {
                return [
                    'shared' => 'provider',
                    'provider' => true
                ];
            }
        };

        $aggregator = new AggregatorConfigProvider(
            [
                $provider,
                static fn (): array => [
                    'shared' => 'callable',
                    'callable' => true,
                ],
            ]
        );

        self::assertSame(
            [
                'shared' => 'callable',
                'provider' => true,
                'callable' => true,
            ],
            $aggregator->getConfig(),
        );
    }

    public function testReturnsAnEmptyConfigWhenProviderHasNoConfig(): void
    {
        self::assertSame(
            [],
            (new AggregatorConfigProvider([static fn (): array => []]))->getConfig(),
        );
    }

    public function testAppendsListsAndRecursivelyMergesAssociativeArrays(): void
    {
        $aggregator = new AggregatorConfigProvider(
            [
                static fn (): array => [
                    'list' => [
                        'first',
                    ],
                    'associative' => [
                        'first' => true,
                        'level2' => [
                            'fiz' => 'biz',
                            'foo' => 'bar',
                        ],
                    ],
                ],
                static fn (): array => [
                    'list' => ['second'],
                    'associative' => [
                        'second' => true,
                        'level2' => [
                            'fiz' => 'baz',
                            'bar' => 'foo',
                        ],
                    ],
                ],
            ]
        );

        self::assertSame(
            [
                'list' => [
                    'first',
                    'second'
                ],
                'associative' => [
                    'first' => true,
                    'level2' => [
                        'fiz' => 'baz',
                        'foo' => 'bar',
                        'bar' => 'foo',
                    ],
                    'second' => true,
                ],
            ],
            $aggregator->getConfig(),
        );
    }

    public function testRecursivelyMergesNestedConfig(): void
    {
        $aggregator = new AggregatorConfigProvider(
            [
                static fn (): array => [
                    'database' => [
                        'host' => 'localhost',
                        'credentials' => [
                            'user' => 'first',
                            'password' => 'secret',
                        ],
                    ],
                    'plugins' => [
                        'first',
                    ],
                ],
                static fn (): array => [
                    'database' => [
                        'port' => 3306,
                        'credentials' => [
                            'user' => 'second'
                        ],
                    ],
                    'plugins' => [
                        'second',
                    ],
                ],
            ]
        );

        self::assertSame(
            [
                'database' => [
                    'host' => 'localhost',
                    'credentials' => [
                        'user' => 'second',
                        'password' => 'secret',
                    ],
                    'port' => 3306,
                ],
                'plugins' => ['first', 'second'],
            ],
            $aggregator->getConfig(),
        );
    }
}
