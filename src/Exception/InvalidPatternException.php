<?php

declare(strict_types=1);

namespace LesConfig\Exception;

use Exception;

final class InvalidPatternException extends Exception implements ConfigException
{
    public function __construct(public readonly string $pattern)
    {
        parent::__construct(sprintf('Invalid pattern "%s".', $pattern));
    }
}
