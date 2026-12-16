<?php

declare(strict_types=1);

namespace SirixTest\Mezzio\RoadRunner\Http;

use Laminas\Diactoros\ResponseFactory;
use Laminas\ServiceManager\ServiceManager;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Sirix\Mezzio\RoadRunner\Http\LongRunningHttpApplication;
use Sirix\Mezzio\RoadRunner\Http\RoadRunnerHttpEntrypoint;
use Sirix\Mezzio\RoadRunner\Http\RoadRunnerHttpEntrypointFactory;
use Sirix\Mezzio\RoadRunner\Runtime\RuntimeResetterInterface;

final class RoadRunnerHttpEntrypointFactoryTest extends TestCase
{
    #[Test]
    public function itResolvesTheThreeServices(): void
    {
        $container = new ServiceManager([
            'services' => [
                LongRunningHttpApplication::class => new LongRunningHttpApplication(
                    $this->createStub(RequestHandlerInterface::class),
                    $this->createStub(RuntimeResetterInterface::class),
                ),
                LoggerInterface::class            => new NullLogger(),
                ResponseFactoryInterface::class   => new ResponseFactory(),
            ],
        ]);

        self::assertInstanceOf(RoadRunnerHttpEntrypoint::class, (new RoadRunnerHttpEntrypointFactory())($container));
    }
}
