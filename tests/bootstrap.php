<?php

declare(strict_types=1);

use Tests\Support\Database\TestDatabaseInitializer;

/**
 * ResolveDesk PHPUnit bootstrap.
 *
 * Loads the framework testing environment and initializes
 * the required database schema before executing tests.
 */

require dirname(__DIR__)
    . '/vendor/codeigniter4/framework/system/Test/bootstrap.php';

TestDatabaseInitializer::initialize();
