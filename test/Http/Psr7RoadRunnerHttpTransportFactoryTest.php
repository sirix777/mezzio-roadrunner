<?php

declare(strict_types=1);

namespace SirixTest\Mezzio\RoadRunner\Http;

use Laminas\ServiceManager\ServiceManager;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sirix\ContainerResolver\Exception\MissingContainerServiceException;
use Sirix\Mezzio\RoadRunner\Http\Psr7RoadRunnerHttpTransportFactory;

final class Psr7RoadRunnerHttpTransportFactoryTest extends TestCase
{
    #[Test]
    public function itFailsClearlyWhenPsr17FactoriesAreMissing(): void
    {
        $this->expectException(MissingContainerServiceException::class);

        (new Psr7RoadRunnerHttpTransportFactory())(new ServiceManager());
    }
}
