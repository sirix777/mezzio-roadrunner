<?php

declare(strict_types=1);

namespace SirixTest\Mezzio\RoadRunner\Exception;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Sirix\Mezzio\RoadRunner\Exception\ApplicationRequestFailedException;

final class ApplicationRequestFailedExceptionTest extends TestCase
{
    #[Test]
    public function itWrapsTheApplicationFailure(): void
    {
        $previous  = new RuntimeException('failure');
        $exception = new ApplicationRequestFailedException($previous);

        self::assertSame('The HTTP application failed to handle the request.', $exception->getMessage());
        self::assertSame($previous, $exception->getPrevious());
    }
}
