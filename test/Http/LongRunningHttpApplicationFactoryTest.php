<?php

declare(strict_types=1);

namespace SirixTest\Mezzio\RoadRunner\Http;

use ArrayObject;
use Laminas\ServiceManager\ServiceManager;
use Mezzio\Application;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Sirix\Mezzio\RoadRunner\Http\LongRunningHttpApplication;
use Sirix\Mezzio\RoadRunner\Http\LongRunningHttpApplicationFactory;
use Sirix\Mezzio\RoadRunner\Runtime\RuntimeResetterInterface;
use Sirix\Mezzio\RoadRunner\Runtime\RuntimeWarmerInterface;

final class LongRunningHttpApplicationFactoryTest extends TestCase
{
    #[Test]
    public function itWiresResetterAndWarmersWithoutLoadingApplicationConfigFiles(): void
    {
        $calls  = new ArrayObject();
        $warmer = new readonly class($calls) implements RuntimeWarmerInterface {
            /** @param ArrayObject<int, string> $calls */
            public function __construct(private ArrayObject $calls) {}

            public function warmup(): void
            {
                $this->calls->append('warmup');
            }
        };
        $resetter = new readonly class($calls) implements RuntimeResetterInterface {
            /** @param ArrayObject<int, string> $calls */
            public function __construct(private ArrayObject $calls) {}

            public function reset(): void
            {
                $this->calls->append('reset');
            }
        };
        $container = $this->container([
            'runtime_warmers' => ['warmer'],
        ], [
            'warmer'                        => $warmer,
            RuntimeResetterInterface::class => $resetter,
        ]);

        $application = (new LongRunningHttpApplicationFactory())($container);
        $application->bootstrap('roadrunner');

        self::assertSame(['warmup'], $calls->getArrayCopy());
    }

    #[Test]
    public function itTreatsMissingWarmersKeyAsEmpty(): void
    {
        $container = $this->container([], [
            RuntimeResetterInterface::class => $this->createStub(RuntimeResetterInterface::class),
        ]);

        $application = (new LongRunningHttpApplicationFactory())($container);
        $application->bootstrap('roadrunner');

        self::assertInstanceOf(LongRunningHttpApplication::class, $application);
    }

    /**
     * @param array<string, mixed> $config
     * @param array<string, mixed> $services
     */
    private function container(array $config, array $services): ServiceManager
    {
        return new ServiceManager([
            'services' => $services + [
                'config'                   => $config,
                Application::class         => $this->createStub(Application::class),
                LoggerInterface::class     => new NullLogger(),
            ],
        ]);
    }
}
