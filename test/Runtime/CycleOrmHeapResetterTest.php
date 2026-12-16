<?php

declare(strict_types=1);

namespace SirixTest\Mezzio\RoadRunner\Runtime;

use Cycle\ORM\Heap\HeapInterface;
use Cycle\ORM\ORMInterface;
use Laminas\ServiceManager\ServiceManager;
use LogicException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sirix\Mezzio\RoadRunner\Runtime\CompositeRuntimeResetterFactory;
use Sirix\Mezzio\RoadRunner\Runtime\CycleOrmHeapResetter;
use Sirix\Mezzio\RoadRunner\Runtime\CycleOrmHeapResetterDelegator;
use Sirix\Mezzio\RoadRunner\Runtime\RuntimeResetterInterface;

final class CycleOrmHeapResetterTest extends TestCase
{
    #[Test]
    public function itDoesNothingUntilAnOrmIsTracked(): void
    {
        $this->expectNotToPerformAssertions();

        (new CycleOrmHeapResetter())->reset();
    }

    #[Test]
    public function itCleansTheHeapOfTheTrackedOrm(): void
    {
        $resetter = new CycleOrmHeapResetter();
        $resetter->track($this->ormExpectingClean());
        $resetter->reset();
    }

    #[Test]
    public function itDoesNotBuildTheOrmOnReset(): void
    {
        $this->expectNotToPerformAssertions();
        // Building the ORM may need the database; a worker must boot and reset without it.
        $container = $this->container();
        $container->setFactory('orm', static fn (): never => throw new LogicException('ORM must not be built'));

        $container->get(RuntimeResetterInterface::class)->reset();
    }

    #[Test]
    public function itTracksTheOrmBuiltByTheContainer(): void
    {
        $orm       = $this->ormExpectingClean();
        $container = $this->container();
        $container->setFactory('orm', static fn (): ORMInterface => $orm);

        self::assertSame($orm, $container->get('orm'));
        $container->get(RuntimeResetterInterface::class)->reset();
    }

    private function ormExpectingClean(): ORMInterface
    {
        $heap = $this->createMock(HeapInterface::class);
        $heap->expects(self::once())->method('clean');
        $orm = $this->createStub(ORMInterface::class);
        $orm->method('getHeap')->willReturn($heap);

        return $orm;
    }

    private function container(): ServiceManager
    {
        return new ServiceManager([
            'services'           => [
                'config' => [
                    'runtime_resetters' => [CycleOrmHeapResetter::class],
                ],
            ],
            'factories'          => [
                CycleOrmHeapResetter::class     => static fn (): CycleOrmHeapResetter => new CycleOrmHeapResetter(),
                RuntimeResetterInterface::class => CompositeRuntimeResetterFactory::class,
            ],
            'invokables'         => [
                CompositeRuntimeResetterFactory::class => CompositeRuntimeResetterFactory::class,
                CycleOrmHeapResetterDelegator::class   => CycleOrmHeapResetterDelegator::class,
            ],
            'delegators'         => [
                'orm' => [CycleOrmHeapResetterDelegator::class],
            ],
        ]);
    }
}
