<?php

declare(strict_types=1);

namespace SirixTest\Mezzio\RoadRunner\Http;

use Laminas\Diactoros\Response;
use Laminas\Diactoros\ServerRequest;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Sirix\Mezzio\RoadRunner\Exception\MalformedRoadRunnerRequestException;
use Sirix\Mezzio\RoadRunner\Exception\RoadRunnerProtocolException;
use Sirix\Mezzio\RoadRunner\Http\Psr7RoadRunnerHttpTransport;
use Spiral\Goridge\Exception\GoridgeException;
use Spiral\RoadRunner\Exception\RoadRunnerException;
use Spiral\RoadRunner\Http\PSR7Worker;
use Spiral\RoadRunner\WorkerInterface;
use Throwable;

final class Psr7RoadRunnerHttpTransportTest extends TestCase
{
    #[Test]
    public function itWaitsWithoutPopulatingServer(): void
    {
        $request = new ServerRequest();
        $worker  = $this->createMock(PSR7Worker::class);
        $worker->expects(self::exactly(2))
            ->method('waitRequest')
            ->with(false)
            ->willReturnOnConsecutiveCalls($request, null)
        ;

        $transport = new Psr7RoadRunnerHttpTransport($worker);

        self::assertSame($request, $transport->waitRequest());
        self::assertNull($transport->waitRequest());
    }

    #[Test]
    public function itMapsRoadRunnerAndGoridgeFailuresToProtocolException(): void
    {
        foreach ([new RoadRunnerException('rr'), new GoridgeException('goridge')] as $failure) {
            $exception = $this->waitFailing($failure);

            self::assertInstanceOf(RoadRunnerProtocolException::class, $exception);
            self::assertSame($failure, $exception->getPrevious());
        }
    }

    #[Test]
    public function itMapsAnyOtherFailureToMalformedRequestException(): void
    {
        $failure   = new RuntimeException('bad');
        $exception = $this->waitFailing($failure);

        self::assertInstanceOf(MalformedRoadRunnerRequestException::class, $exception);
        self::assertSame($failure, $exception->getPrevious());
    }

    #[Test]
    public function itDelegatesRespondErrorAndStop(): void
    {
        $response = new Response();
        $inner    = $this->createMock(WorkerInterface::class);
        $inner->expects(self::once())->method('error')->with('boom');
        $inner->expects(self::once())->method('stop');

        $worker = $this->createMock(PSR7Worker::class);
        $worker->expects(self::once())->method('respond')->with($response);
        $worker->method('getWorker')->willReturn($inner);

        $transport = new Psr7RoadRunnerHttpTransport($worker);
        $transport->respond($response);
        $transport->reportError('boom');
        $transport->stop();
    }

    private function waitFailing(Throwable $failure): Throwable
    {
        $worker = $this->createStub(PSR7Worker::class);
        $worker->method('waitRequest')->willThrowException($failure);

        try {
            (new Psr7RoadRunnerHttpTransport($worker))->waitRequest();
        } catch (Throwable $exception) {
            return $exception;
        }

        self::fail('Expected an exception.');
    }
}
