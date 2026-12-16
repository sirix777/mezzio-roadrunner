<?php

declare(strict_types=1);

namespace Sirix\Mezzio\RoadRunner\Http;

use Composer\InstalledVersions;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;
use Sirix\Mezzio\RoadRunner\Exception\ApplicationRequestFailedException;
use Sirix\Mezzio\RoadRunner\Exception\MalformedRoadRunnerRequestException;
use Throwable;

use function getmypid;
use function hrtime;
use function intdiv;

final readonly class RoadRunnerHttpEntrypoint
{
    public function __construct(
        private LongRunningHttpApplication $longRunningHttpApplication,
        private LoggerInterface $logger,
        private ResponseFactoryInterface $responseFactory,
    ) {}

    public function run(RoadRunnerHttpTransportInterface $roadRunnerHttpTransport): void
    {
        $this->logStart();

        while (true) {
            try {
                $request = $roadRunnerHttpTransport->waitRequest();
            } catch (MalformedRoadRunnerRequestException $exception) {
                $previous = $exception->getPrevious();

                $this->logger->warning('RoadRunner HTTP request mapping failed', [
                    'exception_class' => $previous instanceof Throwable ? $previous::class : $exception::class,
                ]);

                if (! $this->respondToMalformedRequest($roadRunnerHttpTransport)) {
                    return;
                }

                continue;
            } catch (Throwable $exception) {
                $this->reportFailureAndStop($roadRunnerHttpTransport, $exception);

                return;
            }

            if (! $request instanceof ServerRequestInterface) {
                $this->logger->info('RoadRunner HTTP worker stopped gracefully', [
                    'runtime' => 'roadrunner',
                    'pid'     => getmypid(),
                ]);

                return;
            }

            $requestStartedAt = hrtime(true);
            $responseStatus   = null;

            try {
                $this->longRunningHttpApplication->handleRequest(
                    $request,
                    static function(ResponseInterface $response) use ($roadRunnerHttpTransport, &$responseStatus): void {
                        $roadRunnerHttpTransport->respond($response);
                        $responseStatus = $response->getStatusCode();
                    },
                    function() use ($roadRunnerHttpTransport, &$responseStatus): void {
                        $response = $this->textResponse(500, 'Internal Server Error');
                        $roadRunnerHttpTransport->respond($response);
                        $responseStatus = $response->getStatusCode();
                    },
                );
            } catch (ApplicationRequestFailedException $exception) {
                if (! $this->reportApplicationFailure($roadRunnerHttpTransport, $exception)) {
                    $this->stopWorker($roadRunnerHttpTransport);

                    return;
                }
            } catch (Throwable $exception) {
                $this->reportFailureAndStop($roadRunnerHttpTransport, $exception);

                return;
            } finally {
                if (null !== $responseStatus) {
                    $this->logRequestCompleted($request, $responseStatus, $requestStartedAt);
                }
            }
        }
    }

    private function logStart(): void
    {
        $this->longRunningHttpApplication->bootstrap('roadrunner');

        $this->logger->info('RoadRunner HTTP worker started', [
            'runtime'            => 'roadrunner',
            'pid'                => getmypid(),
            'roadrunner_version' => InstalledVersions::getPrettyVersion('roadrunner/roadrunner') ?? 'unknown',
        ]);
    }

    private function respondToMalformedRequest(RoadRunnerHttpTransportInterface $roadRunnerHttpTransport): bool
    {
        try {
            $roadRunnerHttpTransport->respond($this->textResponse(400, 'Bad Request'));
        } catch (Throwable $exception) {
            $this->reportFailureAndStop($roadRunnerHttpTransport, $exception);

            return false;
        }

        return true;
    }

    private function reportApplicationFailure(RoadRunnerHttpTransportInterface $roadRunnerHttpTransport, Throwable $throwable): bool
    {
        return $this->reportFailure($roadRunnerHttpTransport, $throwable->getPrevious() ?? $throwable);
    }

    private function reportFailureAndStop(RoadRunnerHttpTransportInterface $roadRunnerHttpTransport, Throwable $throwable): void
    {
        $this->reportFailure($roadRunnerHttpTransport, $throwable);

        $this->stopWorker($roadRunnerHttpTransport);
    }

    private function reportFailure(RoadRunnerHttpTransportInterface $roadRunnerHttpTransport, Throwable $throwable): bool
    {
        $message = 'RoadRunner HTTP request failed: ' . $throwable::class;

        $this->logger->error('RoadRunner HTTP request failed', [
            'exception_class' => $throwable::class,
        ]);

        try {
            $roadRunnerHttpTransport->reportError($message);
        } catch (Throwable $errorReportingException) {
            $this->logger->error('RoadRunner HTTP worker error reporting failed', [
                'exception_class' => $errorReportingException::class,
            ]);

            return false;
        }

        return true;
    }

    private function stopWorker(RoadRunnerHttpTransportInterface $roadRunnerHttpTransport): void
    {
        try {
            $roadRunnerHttpTransport->stop();
        } catch (Throwable $stopException) {
            $this->logger->error('RoadRunner HTTP worker stop failed', [
                'exception_class' => $stopException::class,
            ]);
        }
    }

    private function logRequestCompleted(ServerRequestInterface $serverRequest, int $responseStatus, int $requestStartedAt): void
    {
        $this->logger->info('RoadRunner HTTP request completed', [
            'method'      => $serverRequest->getMethod(),
            'path'        => $serverRequest->getUri()->getPath(),
            'status'      => $responseStatus,
            'duration_ms' => intdiv(hrtime(true) - $requestStartedAt, 1_000_000),
        ]);
    }

    private function textResponse(int $status, string $body): ResponseInterface
    {
        $response = $this->responseFactory
            ->createResponse($status)
            ->withHeader('Content-Type', 'text/plain; charset=utf-8')
        ;
        $response->getBody()->write($body);

        return $response;
    }
}
