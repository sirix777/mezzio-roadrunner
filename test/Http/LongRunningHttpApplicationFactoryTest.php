<?php

declare(strict_types=1);

namespace SirixTest\Mezzio\RoadRunner\Http;

use ArrayObject;
use Laminas\ServiceManager\ServiceManager;
use Mezzio\Application;
use Mezzio\MiddlewareFactory;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Sirix\Mezzio\RoadRunner\Http\LongRunningHttpApplicationFactory;
use Sirix\Mezzio\RoadRunner\Runtime\RuntimeResetterInterface;
use Sirix\Mezzio\RoadRunner\Runtime\RuntimeWarmerInterface;

use function chdir;
use function getcwd;

final class LongRunningHttpApplicationFactoryTest extends TestCase
{
    private string $cwd;

    protected function setUp(): void
    {
        $this->cwd = (string) getcwd();
        chdir(__DIR__ . '/../Fixture/app');
    }

    protected function tearDown(): void
    {
        chdir($this->cwd);
    }

    #[Test]
    public function itWiresPipelineRoutesResetterAndWarmers(): void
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
        ], $calls, [
            'warmer'                        => $warmer,
            RuntimeResetterInterface::class => $resetter,
        ]);

        $application = (new LongRunningHttpApplicationFactory())($container);
        $application->bootstrap('roadrunner');

        self::assertSame(['pipeline', 'routes', 'warmup'], $calls->getArrayCopy());
    }

    #[Test]
    public function itTreatsMissingWarmersKeyAsEmpty(): void
    {
        $calls     = new ArrayObject();
        $container = $this->container([], $calls, [
            RuntimeResetterInterface::class => $this->createStub(RuntimeResetterInterface::class),
        ]);

        (new LongRunningHttpApplicationFactory())($container)->bootstrap('roadrunner');

        self::assertSame(['pipeline', 'routes'], $calls->getArrayCopy());
    }

    /**
     * @param ArrayObject<int, string> $calls
     * @param array<string, mixed>     $config
     * @param array<string, mixed>     $services
     */
    private function container(array $config, ArrayObject $calls, array $services): ServiceManager
    {
        return new ServiceManager([
            'services' => $services + [
                'config'                   => $config,
                'calls'                    => $calls,
                Application::class         => $this->createStub(Application::class),
                MiddlewareFactory::class   => $this->createStub(MiddlewareFactory::class),
                LoggerInterface::class     => new NullLogger(),
            ],
        ]);
    }
}
