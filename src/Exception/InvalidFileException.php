<?php

declare(strict_types=1);

namespace LesConfig\Exception;

use Exception;

final class InvalidFileException extends Exception implements ConfigException
{
    public function __construct(public readonly string $filename)
    {
        parent::__construct(sprintf('Config file "%s" must return an array.', $filename));
    }
}
