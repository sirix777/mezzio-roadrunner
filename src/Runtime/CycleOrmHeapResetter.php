<?php

declare(strict_types=1);

namespace Sirix\Mezzio\RoadRunner\Runtime;

use Cycle\ORM\ORMInterface;

/** Cleans the heap of the ORM once it exists; never builds it (that may need the database). */
final class CycleOrmHeapResetter implements RuntimeResetterInterface
{
    private ?ORMInterface $orm = null;

    public function track(ORMInterface $orm): void
    {
        $this->orm = $orm;
    }

    public function reset(): void
    {
        $this->orm?->getHeap()->clean();
    }
}
