<?php

declare(strict_types=1);

namespace LesConfigTest;

final class CacheConfigProviderTestObject
{
    public ?self $next = null;

    private string $privateValue;

    public function __construct(public readonly string $value)
    {
        $this->privateValue = 'private value';
    }

    public function privateValue(): string
    {
        return $this->privateValue;
    }
}
