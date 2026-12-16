<?php

declare(strict_types=1);

namespace Sirix\Mezzio\RoadRunner\Runtime;

use Cycle\ORM\ORMInterface;
use Psr\Container\ContainerInterface;
use Sirix\ContainerResolver\ContainerResolver;

/** Hands the ORM to CycleOrmHeapResetter when the container builds it. */
final class CycleOrmHeapResetterDelegator
{
    /**
     * @param callable(): ORMInterface $callback
     */
    public function __invoke(ContainerInterface $container, string $name, callable $callback): ORMInterface
    {
        $orm = $callback();
        ContainerResolver::forFactory($container, self::class)->getAs(CycleOrmHeapResetter::class, CycleOrmHeapResetter::class)->track($orm);

        return $orm;
    }
}
