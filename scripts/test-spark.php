<?php

declare(strict_types=1);

/**
 * ResolveDesk isolated testing CLI bootstrap.
 *
 * Initializes testing-specific path constants before
 * delegating execution to the original Spark entry point.
 */

if (PHP_SAPI !== 'cli') {
    exit(1);
}

// Prevent execution outside the testing environment.
if (getenv('CI_ENVIRONMENT') !== 'testing') {
    fwrite(
        STDERR,
        "This command requires the testing environment.\n"
    );

    exit(1);
}

$_SERVER['CI_ENVIRONMENT'] = 'testing';

$rootPath = dirname(__DIR__);

$testPath = realpath($rootPath . '/tests');
$supportPath = realpath($rootPath . '/tests/_support');
$sparkPath = $rootPath . '/spark';

// Validate required testing directories.
if (
    $testPath === false
    || $supportPath === false
    || ! is_file($sparkPath)
) {
    fwrite(
        STDERR,
        "Required testing paths are missing.\n"
    );

    exit(1);
}

// Initialize testing-specific path constants.
if (! defined('TESTPATH')) {
    define('TESTPATH', $testPath . DIRECTORY_SEPARATOR);
}

if (! defined('SUPPORTPATH')) {
    define('SUPPORTPATH', $supportPath . DIRECTORY_SEPARATOR);
}

// Delegate execution to the original Spark CLI.
require $sparkPath;