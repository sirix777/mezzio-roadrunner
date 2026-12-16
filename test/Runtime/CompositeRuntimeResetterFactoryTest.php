<?php

declare(strict_types=1);

namespace SirixTest\Mezzio\RoadRunner\Runtime;

use Laminas\ServiceManager\ServiceManager;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sirix\ContainerResolver\Exception\ResolverException;
use Sirix\Mezzio\RoadRunner\Runtime\CompositeRuntimeResetter;
use Sirix\Mezzio\RoadRunner\Runtime\CompositeRuntimeResetterFactory;
use Sirix\Mezzio\RoadRunner\Runtime\RuntimeResetterInterface;
use stdClass;

final class CompositeRuntimeResetterFactoryTest extends TestCase
{
    #[Test]
    public function itBuildsResettersFromConfigInOrder(): void
    {
        $calls = [];
        $make  = static function(string $name) use (&$calls): RuntimeResetterInterface {
            return new class($calls, $name) implements RuntimeResetterInterface {
                /** @param list<string> $calls */
                public function __construct(private array &$calls, private readonly string $name) {}

                public function reset(): void
                {
                    $this->calls[] = $this->name;
                }
            };
        };

        $container = new ServiceManager([
            'services' => [
                'config' => [
                    'runtime_resetters' => ['b', 'a'],
                ],
                'a'      => $make('a'),
                'b'      => $make('b'),
            ],
        ]);

        (new CompositeRuntimeResetterFactory())($container)->reset();

        self::assertSame(['b', 'a'], $calls);
    }

    #[Test]
    public function itReturnsAnEmptyCompositeWhenTheKeyIsMissing(): void
    {
        $container = new ServiceManager([
            'services' => [
                'config' => [],
            ],
        ]);

        $composite = (new CompositeRuntimeResetterFactory())($container);

        self::assertInstanceOf(CompositeRuntimeResetter::class, $composite);
        $composite->reset();
    }

    #[Test]
    public function itFailsWhenAListedServiceIsNotAResetter(): void
    {
        $container = new ServiceManager([
            'services' => [
                'config' => [
                    'runtime_resetters' => ['x'],
                ],
                'x'      => new stdClass(),
            ],
        ]);

        $this->expectException(ResolverException::class);

        (new CompositeRuntimeResetterFactory())($container);
    }
}
