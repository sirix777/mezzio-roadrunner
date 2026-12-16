# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to Semantic Versioning.

## [0.1.0] - 2026-12-17

### Added
- PSR-7 RoadRunner HTTP transport with `RoadRunnerProtocolException`, `MalformedRoadRunnerRequestException` and `ApplicationRequestFailedException`.
- Long-running Mezzio application that bootstraps once per worker, runs runtime warmers before the first request and resets runtime state after every request, including when the handler throws.
- RoadRunner HTTP entrypoint that serves requests in a loop, answers `400` and `500` plain-text responses via a PSR-17 response factory, logs request lifecycle and stops the worker on fatal errors.
- Runtime resetters: `CompositeRuntimeResetter`, `LoggerRuntimeResetter`, `PhpSessionRuntimeResetter` and `CycleOrmHeapResetter` with `CycleOrmHeapResetterDelegator`, plus `RuntimeResetterInterface` and `RuntimeWarmerInterface`.
- `ConfigProvider` with container factories and the `runtime_resetters` and `runtime_warmers` config keys.
- README with the worker script, a minimal `.rr.yaml` and resetter wiring.
