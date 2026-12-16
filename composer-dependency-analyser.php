<?php

declare(strict_types=1);

use ShipMonk\ComposerDependencyAnalyser\Config\Configuration;
use ShipMonk\ComposerDependencyAnalyser\Config\ErrorType;

// Temporary: the packages below are first used by code that lands in later tasks.
// Remove the unused-dependency ignores and disableReportingUnmatchedIgnores() once the package is complete.
$configuration = (new Configuration())
    ->disableReportingUnmatchedIgnores()
    ->ignoreErrorsOnPackage('cycle/orm', [ErrorType::DEV_DEPENDENCY_IN_PROD])
    ->ignoreErrorsOnPackage('monolog/monolog', [ErrorType::DEV_DEPENDENCY_IN_PROD])
    ->ignoreErrorsOnExtension('ext-session', [ErrorType::SHADOW_DEPENDENCY]);

foreach (['mezzio/mezzio', 'psr/container', 'psr/http-factory', 'psr/http-server-handler', 'psr/log', 'sirix/container-resolver'] as $package) {
    $configuration->ignoreErrorsOnPackage($package, [ErrorType::UNUSED_DEPENDENCY]);
}

return $configuration;
