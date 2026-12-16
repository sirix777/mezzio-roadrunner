<?php

declare(strict_types=1);

namespace SirixTest\Mezzio\RoadRunner\Http;

use Laminas\Diactoros\Response;
use Laminas\Diactoros\ServerRequest;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Sirix\Mezzio\RoadRunner\Exception\ApplicationRequestFailedException;
use Sirix\Mezzio\RoadRunner\Http\LongRunningHttpApplication;
use Sirix\Mezzio\RoadRunner\Runtime\CompositeRuntimeResetter;
use Sirix\Mezzio\RoadRunner\Runtime\RuntimeResetterInterface;
use Sirix\Mezzio\RoadRunner\Runtime\RuntimeWarmerInterface;
use Throwable;

use function getmypid;

#[CoversClass(LongRunningHttpApplication::class)]
final class LongRunningHttpApplicationTest extends TestCase
{
    #[Test]
    public function itRunsWarmersInOrderBeforeLoggingBootstrap(): void
    {
        $events = [];
        $make   = static function(string $name) use (&$events): RuntimeWarmerInterface {
            return new class($events, $name) implements RuntimeWarmerInterface {
                /** @param list<string> $events */
                public function __construct(private array &$events, private readonly string $name) {}

                public function warmup(): void
                {
                    $this->events[] = $this->name;
                }
            };
        };
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())
            ->method('info')
            ->with('Long-running HTTP runtime bootstrapped', [
                'runtime' => 'roadrunner',
                'pid'     => getmypid(),
            ])
            ->willReturnCallback(static function() use (&$events): void {
                $events[] = 'logged';
            })
        ;

        (new LongRunningHttpApplication(
            $this->createStub(RequestHandlerInterface::class),
            $this->createStub(RuntimeResetterInterface::class),
            $logger,
            [$make('first'), $make('second')],
        ))->bootstrap('roadrunner');

        self::assertSame(['first', 'second', 'logged'], $events);
    }

    #[Test]
    public function itPropagatesAWarmerFailureWithoutLoggingBootstrap(): void
    {
        $failure = new RuntimeException('Warmup failed');
        $warmer  = $this->createStub(RuntimeWarmerInterface::class);
        $warmer->method('warmup')->willThrowException($failure);
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::never())->method('info');

        $application = new LongRunningHttpApplication(
            $this->createStub(RequestHandlerInterface::class),
            $this->createStub(RuntimeResetterInterface::class),
            $logger,
            [$warmer],
        );

        $this->assertThrows($failure, static function() use ($application): void {
            $application->bootstrap('roadrunner');
        });
    }

    #[Test]
    public function testResetsAllResettersAfterEachRequest(): void
    {
        $first       = new SpyRuntimeResetter();
        $second      = new SpyRuntimeResetter();
        $application = $this->createStub(RequestHandlerInterface::class);
        $application->method('handle')->willReturn(new Response());

        $longRunningHttpApplication = new LongRunningHttpApplication($application, new CompositeRuntimeResetter([$first, $second]));
        $longRunningHttpApplication->handleRequest(new ServerRequest(), static function(ResponseInterface $response): void {});
        $longRunningHttpApplication->handleRequest(new ServerRequest(), static function(ResponseInterface $response): void {});

        self::assertSame(2, $first->resets);
        self::assertSame(2, $second->resets);
    }

    #[Test]
    public function testResetsEvenWhenHandlerThrows(): void
    {
        $spy         = new SpyRuntimeResetter();
        $failure     = new RuntimeException('Application failed');
        $application = $this->createStub(RequestHandlerInterface::class);
        $application->method('handle')->willThrowException($failure);

        $longRunningHttpApplication = new LongRunningHttpApplication($application, new CompositeRuntimeResetter([$spy]));

        $this->assertApplicationFailure($failure, static function() use ($longRunningHttpApplication): void {
            $longRunningHttpApplication->handleRequest(new ServerRequest(), static function(ResponseInterface $response): void {});
        });

        self::assertSame(1, $spy->resets);
    }

    #[Test]
    public function itSendsTheApplicationResponseBeforeResettingTheRuntime(): void
    {
        $events                     = [];
        $response                   = new Response();
        $application                = $this->createMock(RequestHandlerInterface::class);
        $runtimeResetter            = $this->createMock(RuntimeResetterInterface::class);
        $longRunningHttpApplication = new LongRunningHttpApplication($application, $runtimeResetter);

        $application->expects(self::once())
            ->method('handle')
            ->willReturnCallback(static function() use (&$events, $response): ResponseInterface {
                $events[] = 'handled';

                return $response;
            })
        ;
        $runtimeResetter->expects(self::once())
            ->method('reset')
            ->willReturnCallback(static function() use (&$events): void {
                $events[] = 'reset';
            })
        ;

        $longRunningHttpApplication->handleRequest(
            new ServerRequest(),
            static function(ResponseInterface $sentResponse) use (&$events, $response): void {
                self::assertSame($response, $sentResponse);
                $events[] = 'sent';
            },
        );

        self::assertSame(['handled', 'sent', 'reset'], $events);
    }

    #[Test]
    public function itSendsAFailureResponseBeforeResettingWhenTheApplicationThrows(): void
    {
        $events                     = [];
        $runtimeException           = new RuntimeException('Application failed');
        $application                = $this->createMock(RequestHandlerInterface::class);
        $runtimeResetter            = $this->createMock(RuntimeResetterInterface::class);
        $longRunningHttpApplication = new LongRunningHttpApplication($application, $runtimeResetter);

        $application->expects(self::once())
            ->method('handle')
            ->willReturnCallback(static function() use (&$events, $runtimeException): never {
                $events[] = 'handled';

                throw $runtimeException;
            })
        ;
        $runtimeResetter->expects(self::once())
            ->method('reset')
            ->willReturnCallback(static function() use (&$events): void {
                $events[] = 'reset';
            })
        ;

        $this->assertApplicationFailure($runtimeException, static function() use ($longRunningHttpApplication, &$events): void {
            $longRunningHttpApplication->handleRequest(
                new ServerRequest(),
                static function(ResponseInterface $response): void {},
                static function(Throwable $throwable) use (&$events): void {
                    self::assertInstanceOf(RuntimeException::class, $throwable);
                    $events[] = 'failure response sent';
                },
            );
        });

        self::assertSame(['handled', 'failure response sent', 'reset'], $events);
    }

    #[Test]
    public function itResetsExactlyOnceWhenTheResponseTransportThrows(): void
    {
        $events                     = [];
        $runtimeException           = new RuntimeException('Transport failed');
        $application                = $this->createMock(RequestHandlerInterface::class);
        $runtimeResetter            = $this->createMock(RuntimeResetterInterface::class);
        $longRunningHttpApplication = new LongRunningHttpApplication($application, $runtimeResetter);

        $application->expects(self::once())
            ->method('handle')
            ->willReturnCallback(static function() use (&$events): ResponseInterface {
                $events[] = 'handled';

                return new Response();
            })
        ;
        $runtimeResetter->expects(self::once())
            ->method('reset')
            ->willReturnCallback(static function() use (&$events): void {
                $events[] = 'reset';
            })
        ;

        $this->assertThrows($runtimeException, static function() use ($longRunningHttpApplication, &$events, $runtimeException): void {
            $longRunningHttpApplication->handleRequest(
                new ServerRequest(),
                static function(ResponseInterface $response) use (&$events, $runtimeException): never {
                    $events[] = 'sent';

                    throw $runtimeException;
                },
            );
        });

        self::assertSame(['handled', 'sent', 'reset'], $events);
    }

    #[Test]
    public function itDoesNotHideAFailureResponseTransportExceptionAsAnApplicationFailure(): void
    {
        $events                     = [];
        $applicationFailure         = new RuntimeException('Application failed');
        $transportFailure           = new RuntimeException('Failure response transport failed');
        $application                = $this->createMock(RequestHandlerInterface::class);
        $runtimeResetter            = $this->createMock(RuntimeResetterInterface::class);
        $longRunningHttpApplication = new LongRunningHttpApplication($application, $runtimeResetter);

        $application->expects(self::once())->method('handle')->willThrowException($applicationFailure);
        $runtimeResetter->expects(self::once())->method('reset')->willReturnCallback(static function() use (&$events): void {
            $events[] = 'reset';
        });

        $this->assertThrows($transportFailure, static function() use ($longRunningHttpApplication, &$events, $transportFailure): void {
            $longRunningHttpApplication->handleRequest(
                new ServerRequest(),
                static function(ResponseInterface $response): void {},
                static function(Throwable $throwable) use (&$events, $transportFailure): never {
                    $events[] = 'failure response sent';

                    throw $transportFailure;
                },
            );
        });

        self::assertSame(['failure response sent', 'reset'], $events);
    }

    #[Test]
    public function itDoesNotLogAnApplicationExceptionMessage(): void
    {
        $application        = $this->createMock(RequestHandlerInterface::class);
        $resetter           = $this->createStub(RuntimeResetterInterface::class);
        $logger             = $this->createMock(LoggerInterface::class);
        $runtimeException   = new RuntimeException('database password is secret');

        $application->expects(self::once())->method('handle')->willThrowException($runtimeException);
        $logger->expects(self::once())
            ->method('error')
            ->with(
                'Long-running HTTP request failed',
                self::callback(static fn (array $context): bool => ! isset($context['message'])
                    && RuntimeException::class === $context['exception_class']),
            )
        ;

        $longRunningHttpApplication = new LongRunningHttpApplication($application, $resetter, $logger);

        $this->assertApplicationFailure($runtimeException, static function() use ($longRunningHttpApplication): void {
            $longRunningHttpApplication->handleRequest(new ServerRequest(), static function(ResponseInterface $response): void {});
        });
    }

    private function assertThrows(Throwable $throwable, callable $callback): void
    {
        try {
            $callback();
            self::fail('Expected an exception to be thrown.');
        } catch (Throwable $exception) {
            self::assertSame($throwable, $exception);
        }
    }

    private function assertApplicationFailure(Throwable $throwable, callable $callback): void
    {
        try {
            $callback();
            self::fail('Expected an exception to be thrown.');
        } catch (ApplicationRequestFailedException $exception) {
            self::assertSame($throwable, $exception->getPrevious());
        }
    }
}

final class SpyRuntimeResetter implements RuntimeResetterInterface
{
    public int $resets = 0;

    public function reset(): void
    {
        ++$this->resets;
    }
}
