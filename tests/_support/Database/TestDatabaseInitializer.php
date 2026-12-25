<?php

declare(strict_types=1);

namespace Tests\Support\Database;

use CodeIgniter\Database\BaseConnection;
use Config\Database;
use Config\Migrations;
use RuntimeException;

/**
 * Initializes the isolated ResolveDesk testing database.
 *
 * Only pending migrations are executed.
 * Existing migrations are never automatically rolled back.
 */
final class TestDatabaseInitializer
{
    private const DATABASE_NAME = 'resolvedesk_test';

    private const DATABASE_USER = 'resolvedesk_test_user';

    private const MIGRATION_NAMESPACES = [
        'CodeIgniter\Shield',
        'CodeIgniter\Settings',
        'App',
    ];

    public static function initialize(): void
    {
        if (ENVIRONMENT !== 'testing') {
            throw new RuntimeException(
                'Database initialization requires the testing environment.'
            );
        }

        $db = Database::connect('tests', false);

        try {
            self::assertSafeConnection($db);
            self::runMigrations($db);
            self::assertRequiredSchema($db);
        } finally {
            $db->close();
        }
    }

    private static function assertSafeConnection(
        BaseConnection $db
    ): void {
        $identity = $db->query(
            "SELECT DATABASE() AS database_name,
             SUBSTRING_INDEX(CURRENT_USER(), '@', 1) AS username"
        )->getRowArray();

        if (
            $identity === null
            || $identity['database_name'] !== self::DATABASE_NAME
            || $identity['username'] !== self::DATABASE_USER
        ) {
            throw new RuntimeException(
                'Unsafe test database connection.'
            );
        }
    }

    private static function runMigrations(
        BaseConnection $db
    ): void {
        $config = new Migrations();
        $config->enabled = true;

        $runner = service(
            'migrations',
            $config,
            $db,
            false
        );

        $runner->setSilent(true);

        foreach (self::MIGRATION_NAMESPACES as $namespace) {
            $runner->setNamespace($namespace);

            if ($runner->latest('tests') !== true) {
                throw new RuntimeException(
                    'Test database migration failed: ' . $namespace
                );
            }
        }
    }

    private static function assertRequiredSchema(
        BaseConnection $db
    ): void {
        $requiredTables = [
            'users',
            'auth_identities',
            'auth_logins',
            'auth_token_logins',
            'auth_remember_tokens',
            'auth_groups_users',
            'auth_permissions_users',
            'settings',
            'migrations',
        ];

        foreach ($requiredTables as $table) {
            if (! $db->tableExists($table)) {
                throw new RuntimeException(
                    'Required test database table is missing: ' . $table
                );
            }
        }

        if (! $db->fieldExists('context', 'settings')) {
            throw new RuntimeException(
                'Required settings context column is missing.'
            );
        }
    }
}
