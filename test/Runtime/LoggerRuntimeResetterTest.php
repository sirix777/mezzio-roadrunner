<?php

declare(strict_types=1);

namespace SirixTest\Mezzio\RoadRunner\Runtime;

use Laminas\ServiceManager\ServiceManager;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Sirix\Mezzio\RoadRunner\Runtime\LoggerRuntimeResetter;
use Sirix\Mezzio\RoadRunner\Runtime\LoggerRuntimeResetterFactory;

final class LoggerRuntimeResetterTest extends TestCase
{
    #[Test]
    public function itResetsAResettableMonologLogger(): void
    {
        $handler = new class extends TestHandler {
            public int $resets = 0;

            public function reset(): void
            {
                ++$this->resets;
                parent::reset();
            }
        };

        (new LoggerRuntimeResetter(new Logger('test', [$handler])))->reset();

        self::assertSame(1, $handler->resets);
    }

    #[Test]
    public function itIgnoresAPlainPsrLogger(): void
    {
        $this->expectNotToPerformAssertions();

        (new LoggerRuntimeResetter(new NullLogger()))->reset();
    }

    #[Test]
    public function itIsBuiltFromTheContainerLogger(): void
    {
        $container = new ServiceManager([
            'services' => [
                LoggerInterface::class => new NullLogger(),
            ],
        ]);

        self::assertInstanceOf(LoggerRuntimeResetter::class, (new LoggerRuntimeResetterFactory())($container));
    }
}
