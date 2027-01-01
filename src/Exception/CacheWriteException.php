<?php

declare(strict_types=1);

namespace LesConfig\Exception;

use RuntimeException;

final class CacheWriteException extends RuntimeException implements ConfigException
{
}
