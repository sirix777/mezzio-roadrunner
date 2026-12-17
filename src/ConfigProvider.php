<?php

declare(strict_types=1);

namespace Sirix\Mezzio\RoadRunner;

use Sirix\Mezzio\RoadRunner\Http\LongRunningHttpApplication;
use Sirix\Mezzio\RoadRunner\Http\LongRunningHttpApplicationFactory;
use Sirix\Mezzio\RoadRunner\Http\Psr7RoadRunnerHttpTransport;
use Sirix\Mezzio\RoadRunner\Http\Psr7RoadRunnerHttpTransportFactory;
use Sirix\Mezzio\RoadRunner\Http\RoadRunnerHttpEntrypoint;
use Sirix\Mezzio\RoadRunner\Http\RoadRunnerHttpEntrypointFactory;
use Sirix\Mezzio\RoadRunner\Http\RoadRunnerHttpTransportInterface;
use Sirix\Mezzio\RoadRunner\Runtime\CompositeRuntimeResetter;
use Sirix\Mezzio\RoadRunner\Runtime\CompositeRuntimeResetterFactory;
use Sirix\Mezzio\RoadRunner\Runtime\CycleOrmHeapResetter;
use Sirix\Mezzio\RoadRunner\Runtime\CycleOrmHeapResetterDelegator;
use Sirix\Mezzio\RoadRunner\Runtime\LoggerRuntimeResetter;
use Sirix\Mezzio\RoadRunner\Runtime\LoggerRuntimeResetterFactory;
use Sirix\Mezzio\RoadRunner\Runtime\PhpSessionRuntimeResetter;
use Sirix\Mezzio\RoadRunner\Runtime\RuntimeResetterInterface;

final class ConfigProvider
{
    /**
     * @return array<string, mixed>
     */
    public function __invoke(): array
    {
        return [
            'dependencies'      => $this->getDependencies(),
            'runtime_resetters' => [],
            'runtime_warmers'   => [],
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function getDependencies(): array
    {
        return [
            'invokables' => [
                PhpSessionRuntimeResetter::class      => PhpSessionRuntimeResetter::class,
                CycleOrmHeapResetter::class           => CycleOrmHeapResetter::class,
                CycleOrmHeapResetterDelegator::class  => CycleOrmHeapResetterDelegator::class,
            ],
            'factories'  => [
                CompositeRuntimeResetter::class      => CompositeRuntimeResetterFactory::class,
                LoggerRuntimeResetter::class         => LoggerRuntimeResetterFactory::class,
                LongRunningHttpApplication::class    => LongRunningHttpApplicationFactory::class,
                RoadRunnerHttpEntrypoint::class      => RoadRunnerHttpEntrypointFactory::class,
                Psr7RoadRunnerHttpTransport::class   => Psr7RoadRunnerHttpTransportFactory::class,
            ],
            'aliases'    => [
                RuntimeResetterInterface::class         => CompositeRuntimeResetter::class,
                RoadRunnerHttpTransportInterface::class => Psr7RoadRunnerHttpTransport::class,
            ],
        ];
    }
}
