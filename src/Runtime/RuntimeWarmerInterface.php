<?php

declare(strict_types=1);

namespace Sirix\Mezzio\RoadRunner\Runtime;

interface RuntimeWarmerInterface
{
    /**
     * Runs once per worker, before the first request is served.
     */
    public function warmup(): void;
}
