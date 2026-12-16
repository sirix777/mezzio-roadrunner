<?php

declare(strict_types=1);

namespace Sirix\Mezzio\RoadRunner\Http;

use Psr\Container\ContainerInterface;
use Psr\Http\Message\ServerRequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\UploadedFileFactoryInterface;
use Sirix\ContainerResolver\ContainerResolver;
use Spiral\RoadRunner\Http\PSR7Worker;
use Spiral\RoadRunner\Worker;

final class Psr7RoadRunnerHttpTransportFactory
{
    public function __invoke(ContainerInterface $container): Psr7RoadRunnerHttpTransport
    {
        $containerResolver = ContainerResolver::forFactory($container, self::class);

        // Resolve the factories first so a missing one fails clearly before touching the RoadRunner environment.
        $serverRequestFactory = $containerResolver->getAs(ServerRequestFactoryInterface::class, ServerRequestFactoryInterface::class);
        $streamFactory        = $containerResolver->getAs(StreamFactoryInterface::class, StreamFactoryInterface::class);
        $uploadedFileFactory  = $containerResolver->getAs(UploadedFileFactoryInterface::class, UploadedFileFactoryInterface::class);

        return new Psr7RoadRunnerHttpTransport(
            new PSR7Worker(Worker::create(), $serverRequestFactory, $streamFactory, $uploadedFileFactory),
        );
    }
}
