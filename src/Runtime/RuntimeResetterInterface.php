<?php

declare(strict_types=1);

namespace Sirix\Mezzio\RoadRunner\Runtime;

/** Drops per-request state between requests of a long-running worker (RoadRunner). */
interface RuntimeResetterInterface
{
    public function reset(): void;
}
