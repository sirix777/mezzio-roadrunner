<?php

declare(strict_types=1);

namespace Sirix\Mezzio\RoadRunner\Http;

use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Log\LoggerInterface;
use Sirix\ContainerResolver\ContainerResolver;

final class RoadRunnerHttpEntrypointFactory
{
    public function __invoke(ContainerInterface $container): RoadRunnerHttpEntrypoint
    {
        $containerResolver = ContainerResolver::forFactory($container, self::class);

        return new RoadRunnerHttpEntrypoint(
            $containerResolver->getAs(LongRunningHttpApplication::class, LongRunningHttpApplication::class),
            $containerResolver->getAs(LoggerInterface::class, LoggerInterface::class),
            $containerResolver->getAs(ResponseFactoryInterface::class, ResponseFactoryInterface::class),
        );
    }
}
