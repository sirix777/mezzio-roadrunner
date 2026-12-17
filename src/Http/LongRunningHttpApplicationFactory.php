<?php

declare(strict_types=1);

namespace Sirix\Mezzio\RoadRunner\Http;

use Mezzio\Application;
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

        $warmers = [];

        foreach ($configReader->nonEmptyStringList('runtime_warmers', []) as $warmerId) {
            $warmers[] = $containerResolver->getAs($warmerId, RuntimeWarmerInterface::class);
        }

        // The pipeline and routes are attached by the worker script, as in the Mezzio skeleton's public/index.php.
        return new LongRunningHttpApplication(
            $containerResolver->getAs(Application::class, Application::class),
            $containerResolver->getAs(RuntimeResetterInterface::class, RuntimeResetterInterface::class),
            $containerResolver->getAs(LoggerInterface::class, LoggerInterface::class),
            $warmers,
        );
    }
}
