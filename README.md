# lesname/config

A small PHP configuration library built around composable config providers.

## Installation

Install the package with Composer:

```bash
composer require lesname/config
```

## Usage

Every provider implements `LesConfig\ConfigProvider` and returns a PHP array from `getConfig()`:

```php
use LesConfig\ArrayConfigProvider;

$provider = new ArrayConfigProvider([
    'database' => [
        'host' => 'localhost',
        'port' => 3306,
    ],
]);

$config = $provider->getConfig();
```

### Combining providers

`AggregatorConfigProvider` accepts a list of providers or callables.

```php
use LesConfig\AggregatorConfigProvider;
use LesConfig\ArrayConfigProvider;

$provider = new AggregatorConfigProvider([
    new ArrayConfigProvider([
        'database' => ['host' => 'localhost'],
        'plugins' => ['base'],
    ]),
    static fn (): array => [
        'database' => ['port' => 3306],
        'plugins' => ['extra'],
    ],
]);

$config = $provider->getConfig();
// database: ['host' => 'localhost', 'port' => 3306]
// plugins: ['base', 'extra']
```

### Loading PHP files

`PhpFilesConfigProvider` loads an explicit list of PHP files, each of which must return an array. Use `fromGlob()` to create a provider from a glob pattern:

```php
// config/database.php
return [
    'database' => ['host' => 'localhost'],
];
```

```php
use LesConfig\PhpFilesConfigProvider;

$provider = PhpFilesConfigProvider::fromGlob(__DIR__ . '/config/*.php');
$config = $provider->getConfig();
```

The constructor can also receive file paths directly. `fromGlob()` resolves the pattern when the provider is created; matched files are included as PHP, so only use trusted files. Files are merged in the order returned by `glob()`.

### Processing configuration

`ProcessorConfigProvider` gets configuration from another provider and passes it through a list of processors in order. A processor can be a callable or an implementation of `LesConfig\Processor\Processor`. Useful for optimizing configurations.

```php
use LesConfig\ArrayConfigProvider;
use LesConfig\ProcessorConfigProvider;

$provider = new ProcessorConfigProvider(
    new ArrayConfigProvider(['application' => ['order' => [5, 2, 1, 7]]]),
    [
        static function (array $config): array {
            sort($config['application']['order']);

            return $config;
        },
    ],
);

$config = $provider->getConfig();
```

### Caching configuration

`CacheConfigProvider` reads an array from the given PHP cache file when available. If the file is absent, invalid, or does not return an array, it calls the wrapped provider and writes the result to the file.

```php
use LesConfig\CacheConfigProvider;
use LesConfig\PhpFilesConfigProvider;

$provider = new CacheConfigProvider(
    PhpFilesConfigProvider::fromGlob(__DIR__ . '/config/*.php'),
    __DIR__ . '/var/config-cache.php',
);

$config = $provider->getConfig();
```

The cache file is plain PHP generated with `var_export()` and is included when read. Keep it writable only by trusted processes. The directory containing the cache file must already exist and be writable; a write failure throws `LesConfig\Exception\CacheWriteException`.