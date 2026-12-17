<?php

declare(strict_types=1);

namespace SirixTest\Mezzio\RoadRunner\Runtime;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sirix\Mezzio\RoadRunner\Runtime\CompositeRuntimeResetter;
use Sirix\Mezzio\RoadRunner\Runtime\RuntimeResetterInterface;

final class CompositeRuntimeResetterTest extends TestCase
{
    #[Test]
    public function itResetsEveryResetterInOrder(): void
    {
        $calls = [];
        $first = new class($calls, 'first') implements RuntimeResetterInterface {
            /** @param list<string> $calls */
            public function __construct(private array &$calls, private readonly string $name) {}

            public function reset(): void
            {
                $this->calls[] = $this->name;
            }
        };
        $second = new class($calls, 'second') implements RuntimeResetterInterface {
            /** @param list<string> $calls */
            public function __construct(private array &$calls, private readonly string $name) {}

            public function reset(): void
            {
                $this->calls[] = $this->name;
            }
        };

        (new CompositeRuntimeResetter([$first, $second]))->reset();

        self::assertSame(['first', 'second'], $calls);
    }
}
