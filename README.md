# sirix/mezzio-roadrunner

RoadRunner HTTP worker layer for Mezzio: a PSR-7 transport, a long-running application that boots Mezzio once and serves many requests, and runtime resetters that clean per-request state between them.

## Installation

```bash
composer require sirix/mezzio-roadrunner
```

Requires PHP 8.3-8.6. With `laminas/laminas-component-installer` the `ConfigProvider` is registered for you; otherwise add `Sirix\Mezzio\RoadRunner\ConfigProvider` to your config aggregator.

Optional packages enable the bundled resetters: `ext-session` (PHP session), `cycle/orm` (ORM heap), `monolog/monolog` (logger).

## What it does

- Waits for requests from RoadRunner and maps them to PSR-7 server requests (`Psr7RoadRunnerHttpTransport`).
- Handles each request through the Mezzio `Application` from the container (`LongRunningHttpApplication`); the worker script attaches the pipeline and routes once per worker, as `public/index.php` does.
- Runs `RuntimeWarmerInterface` services once per worker before the first request, and `RuntimeResetterInterface` services after every request, even when the handler throws.
- Answers `400 Bad Request` for malformed requests and `500 Internal Server Error` when the application fails (`text/plain; charset=utf-8`), logs each request and stops the worker on unrecoverable errors (`RoadRunnerHttpEntrypoint`).

## Required container services

The container must provide:

- Mezzio `Application` and `MiddlewareFactory`;
- `Psr\Log\LoggerInterface`;
- PSR-17 `ServerRequestFactoryInterface`, `StreamFactoryInterface`, `UploadedFileFactoryInterface` and `ResponseFactoryInterface` (for example from `laminas/laminas-diactoros`).

## Worker script

`public/index-roadrunner.php`:

```php
<?php

declare(strict_types=1);

use Mezzio\Application;
use Mezzio\MiddlewareFactory;
use Psr\Container\ContainerInterface;
use Sirix\Mezzio\RoadRunner\Http\RoadRunnerHttpEntrypoint;
use Sirix\Mezzio\RoadRunner\Http\RoadRunnerHttpTransportInterface;

// RoadRunner talks over the pipes: any stray output would corrupt the protocol.
ob_start(static function (string $output): string {
    if ('' !== $output) {
        fwrite(STDERR, "Unexpected PHP worker stdout was suppressed.\n");
    }

    return '';
}, 1);

chdir(dirname(__DIR__));

require 'vendor/autoload.php';

/** @var ContainerInterface $container */
$container = require 'config/container.php';

// Same as public/index.php: the shared Application instance is what the worker serves.
$app     = $container->get(Application::class);
$factory = $container->get(MiddlewareFactory::class);
(require 'config/pipeline.php')($app, $factory, $container);
(require 'config/routes.php')($app, $factory, $container);

$container->get(RoadRunnerHttpEntrypoint::class)->run(
    $container->get(RoadRunnerHttpTransportInterface::class),
);
```

## Minimal `.rr.yaml`

```yaml
version: "3"

server:
  command: "php public/index-roadrunner.php"
  relay: "pipes"

http:
  address: "0.0.0.0:8080"
  pool:
    num_workers: 2
    supervisor:
      max_worker_memory: 256
      exec_ttl: 60s
```

## Runtime resetters and warmers

Both are lists of service ids in the application config; both default to empty.

```php
return [
    'runtime_resetters' => [
        MyCacheResetter::class,      // implements RuntimeResetterInterface
    ],
    'runtime_warmers' => [
        MyRouteCacheWarmer::class,   // implements RuntimeWarmerInterface
    ],
];
```

`RuntimeResetterInterface::reset()` is called after every request. `RuntimeWarmerInterface::warmup()` is called once per worker, before the first request. Services listed in `runtime_resetters` are combined by `CompositeRuntimeResetter`, which is what the application receives as `RuntimeResetterInterface`. The bundled resetters (`LoggerRuntimeResetter`, `PhpSessionRuntimeResetter`, `CycleOrmHeapResetter`) are opt-in: none runs until its class is listed in `runtime_resetters`.

Bundled resetters:

- `LoggerRuntimeResetter` resets a logger that implements `Monolog\ResettableInterface`; other loggers are left untouched.
- `PhpSessionRuntimeResetter` writes and closes an active PHP session and clears the session id (needs `ext-session`).
- `CycleOrmHeapResetter` cleans the Cycle ORM heap (needs `cycle/orm`).

## Cycle ORM wiring

The ORM is not built by the resetter (building it may need the database). Instead, a delegator hands the ORM to the resetter when the container creates it:

```php
use Sirix\Mezzio\RoadRunner\Runtime\CycleOrmHeapResetter;
use Sirix\Mezzio\RoadRunner\Runtime\CycleOrmHeapResetterDelegator;

return [
    'dependencies' => [
        'delegators' => [
            'orm' => [CycleOrmHeapResetterDelegator::class],
        ],
    ],
    'runtime_resetters' => [
        CycleOrmHeapResetter::class,
    ],
];
```

The key must be the service id that has the factory, not an alias; with `sirix/cycle-orm-factory` that id is `'orm'`.

## License

MIT
