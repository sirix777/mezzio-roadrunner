<?php

declare(strict_types=1);

namespace SirixTest\Mezzio\RoadRunner\Http;

use Laminas\Diactoros\ServerRequestFactory;
use Laminas\Diactoros\StreamFactory;
use Laminas\Diactoros\UploadedFileFactory;
use Laminas\ServiceManager\ServiceManager;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\UploadedFileFactoryInterface;
use Sirix\ContainerResolver\Exception\MissingContainerServiceException;
use Sirix\Mezzio\RoadRunner\Http\Psr7RoadRunnerHttpTransport;
use Sirix\Mezzio\RoadRunner\Http\Psr7RoadRunnerHttpTransportFactory;

use function ob_end_clean;
use function ob_get_level;

final class Psr7RoadRunnerHttpTransportFactoryTest extends TestCase
{
    #[Test]
    public function itFailsClearlyWhenPsr17FactoriesAreMissing(): void
    {
        $this->expectException(MissingContainerServiceException::class);

        (new Psr7RoadRunnerHttpTransportFactory())(new ServiceManager());
    }

    #[Test]
    public function itBuildsTheTransportFromThePsr17FactoriesInTheContainer(): void
    {
        $container = new ServiceManager([
            'services' => [
                ServerRequestFactoryInterface::class => new ServerRequestFactory(),
                StreamFactoryInterface::class        => new StreamFactory(),
                UploadedFileFactoryInterface::class  => new UploadedFileFactory(),
            ],
        ]);

        $bufferLevel = ob_get_level();

        try {
            self::assertInstanceOf(Psr7RoadRunnerHttpTransport::class, (new Psr7RoadRunnerHttpTransportFactory())($container));
        } finally {
            // RoadRunner's worker opens its own output buffer to keep stray output off the relay.
            while (ob_get_level() > $bufferLevel) {
                ob_end_clean();
            }
        }
    }
}
