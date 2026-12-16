<?php

declare(strict_types=1);

namespace Sirix\Mezzio\RoadRunner\Http;

use Mezzio\Application;
use Mezzio\MiddlewareFactory;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Sirix\ContainerResolver\ConfigReader;
use Sirix\ContainerResolver\ContainerResolver;
use Sirix\Mezzio\RoadRunner\Runtime\RuntimeResetterInterface;
use Sirix\Mezzio\RoadRunner\Runtime\RuntimeWarmerInterface;

final class LongRunningHttpApplicationFactory
{
    public function __invoke(ContainerInterface $container): LongRunningHttpApplication
    {
        $containerResolver = ContainerResolver::forFactory($container, self::class);
        $configReader      = ConfigReader::fromContainer($containerResolver);

        $application       = $containerResolver->getAs(Application::class, Application::class);
        $middlewareFactory = $containerResolver->getAs(MiddlewareFactory::class, MiddlewareFactory::class);

        // Relative to the working directory, as in a standard Mezzio skeleton.
        // @phpstan-ignore require.fileNotFound
        (require 'config/pipeline.php')($application, $middlewareFactory, $container);
        // @phpstan-ignore require.fileNotFound
        (require 'config/routes.php')($application, $middlewareFactory, $container);

        $warmers = [];

        foreach ($configReader->nonEmptyStringList('runtime_warmers', []) as $warmerId) {
            $warmers[] = $containerResolver->getAs($warmerId, RuntimeWarmerInterface::class);
        }

        return new LongRunningHttpApplication(
            $application,
            $containerResolver->getAs(RuntimeResetterInterface::class, RuntimeResetterInterface::class),
            $containerResolver->getAs(LoggerInterface::class, LoggerInterface::class),
            $warmers,
        );
    }
}
