<?php

declare(strict_types=1);

namespace Sirix\Mezzio\RoadRunner\Runtime;

use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Sirix\ContainerResolver\ContainerResolver;

final class LoggerRuntimeResetterFactory
{
    public function __invoke(ContainerInterface $container): LoggerRuntimeResetter
    {
        return new LoggerRuntimeResetter(
            ContainerResolver::forFactory($container, self::class)->getAs(LoggerInterface::class, LoggerInterface::class),
        );
    }
}
