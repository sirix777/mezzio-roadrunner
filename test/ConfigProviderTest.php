<?php

declare(strict_types=1);

namespace SirixTest\Mezzio\RoadRunner;

use ArrayObject;
use Laminas\Diactoros\ResponseFactory;
use Laminas\Diactoros\ServerRequestFactory;
use Laminas\Diactoros\StreamFactory;
use Laminas\Diactoros\UploadedFileFactory;
use Laminas\ServiceManager\ServiceManager;
use Mezzio\Application;
use Mezzio\MiddlewareFactory;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ServerRequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\UploadedFileFactoryInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Sirix\Mezzio\RoadRunner\ConfigProvider;
use Sirix\Mezzio\RoadRunner\Http\RoadRunnerHttpEntrypoint;
use Sirix\Mezzio\RoadRunner\Http\RoadRunnerHttpTransportInterface;
use Sirix\Mezzio\RoadRunner\Runtime\CompositeRuntimeResetter;
use Sirix\Mezzio\RoadRunner\Runtime\CycleOrmHeapResetter;
use Sirix\Mezzio\RoadRunner\Runtime\RuntimeResetterInterface;

use function chdir;
use function getcwd;

final class ConfigProviderTest extends TestCase
{
    private string $cwd;

    protected function setUp(): void
    {
        $this->cwd = (string) getcwd();
        chdir(__DIR__ . '/Fixture/app');
    }

    protected function tearDown(): void
    {
        chdir($this->cwd);
    }

    #[Test]
    public function itExposesEmptyResetterAndWarmerLists(): void
    {
        $config = (new ConfigProvider())();

        self::assertSame([], $config['runtime_resetters']);
        self::assertSame([], $config['runtime_warmers']);
        self::assertArrayHasKey(RoadRunnerHttpTransportInterface::class, $config['dependencies']['aliases']);
    }

    #[Test]
    public function itWiresTheEntrypointInAServiceManager(): void
    {
        self::assertInstanceOf(RoadRunnerHttpEntrypoint::class, $this->container()->get(RoadRunnerHttpEntrypoint::class));
    }

    #[Test]
    public function itResolvesTheResetterAliasToAnEmptyComposite(): void
    {
        $resetter = $this->container()->get(RuntimeResetterInterface::class);

        self::assertInstanceOf(CompositeRuntimeResetter::class, $resetter);
    }

    #[Test]
    public function itSharesCycleOrmHeapResetter(): void
    {
        $container = $this->container();

        self::assertSame(
            $container->get(CycleOrmHeapResetter::class),
            $container->get(CycleOrmHeapResetter::class),
        );
    }

    private function container(): ServiceManager
    {
        $config = (new ConfigProvider())();

        return new ServiceManager($config['dependencies'] + [
            'services' => [
                'config'                               => $config,
                'calls'                                => new ArrayObject(),
                LoggerInterface::class                 => new NullLogger(),
                Application::class                     => $this->createStub(Application::class),
                MiddlewareFactory::class               => $this->createStub(MiddlewareFactory::class),
                ResponseFactoryInterface::class        => new ResponseFactory(),
                ServerRequestFactoryInterface::class   => new ServerRequestFactory(),
                StreamFactoryInterface::class          => new StreamFactory(),
                UploadedFileFactoryInterface::class    => new UploadedFileFactory(),
            ],
        ]);
    }
}
