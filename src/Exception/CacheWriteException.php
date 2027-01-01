<?php

declare(strict_types=1);

namespace LesConfig\Exception;

use RuntimeException;

final class CacheWriteException extends RuntimeException implements ConfigException
{
    public function __construct(public readonly string $filename)
    {
        parent::__construct(sprintf('Unable to write config cache file "%s".', $filename));
    }
}
