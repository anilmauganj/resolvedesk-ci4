<?php

declare(strict_types=1);

namespace Tests\Integration;

use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

final class DatabaseSafetyTest extends CIUnitTestCase
{
    public function testApplicationRunsInTestingEnvironment(): void
    {
        $this->assertSame('testing', ENVIRONMENT);
    }

    public function testDefaultDatabaseGroupIsTests(): void
    {
        $config = config(Database::class);

        $this->assertSame('tests', $config->defaultGroup);
    }

    public function testTestingDatabaseConfigurationIsSafe(): void
    {
        $config = config(Database::class);

        $this->assertSame(
            'resolvedesk_test',
            $config->tests['database']
        );

        $this->assertSame(
            'resolvedesk_test_user',
            $config->tests['username']
        );

        $this->assertSame('MySQLi', $config->tests['DBDriver']);

        $this->assertEmpty($config->tests['DSN']);
    }

    public function testActualDatabaseConnectionIsSafe(): void
    {
        $this->assertSame('testing', ENVIRONMENT);

        $db = Database::connect(null, false);

        try {
            $result = $db->query(
                "SELECT DATABASE() AS database_name,
                 SUBSTRING_INDEX(CURRENT_USER(), '@', 1) AS username"
            )->getRowArray();

            $this->assertSame(
                'resolvedesk_test',
                $result['database_name']
            );

            $this->assertSame(
                'resolvedesk_test_user',
                $result['username']
            );
        } finally {
            $db->close();
        }
    }

    public function testTestingUserCannotAccessDevelopmentDatabase(): void
    {
        $db = Database::connect('tests', false);

        try {
            // Verify the current connection first.
            $result = $db->query(
                'SELECT DATABASE() AS database_name'
            )->getRowArray();

            $this->assertSame(
                'resolvedesk_test',
                $result['database_name']
            );

            // Unauthorized database access must fail.
            $this->expectException(
                \CodeIgniter\Database\Exceptions\DatabaseException::class
            );

            $this->expectExceptionMessage('Access denied');

            $db->query('USE `resolvedesk_dev`');

        } finally {
            $db->close();
        }
    }

    public function testGuardRejectsDevelopmentDatabase(): void
    {
        $this->assertUnsafeConfiguration(
            'database.tests.database',
            'resolvedesk_dev',
            'Unsafe testing database configuration.'
        );
    }

    public function testGuardRejectsDevelopmentUser(): void
    {
        $this->assertUnsafeConfiguration(
            'database.tests.username',
            'resolvedesk_dev_user',
            'Unsafe testing database user.'
        );
    }

    public function testGuardRejectsCustomDSN(): void
    {
        $this->assertUnsafeConfiguration(
            'database.tests.DSN',
            'mysql://localhost/unsafe_database',
            'DSN is not allowed for testing database.'
        );
    }

    public function testExplicitDefaultConfigurationUsesTestingDatabase(): void
    {
        $config = new Database();

        $this->assertSame(
            'resolvedesk_test',
            $config->default['database']
        );
    }

    public function testExplicitDefaultConfigurationUsesTestingUser(): void
    {
        $config = new Database();

        $this->assertSame(
            'resolvedesk_test_user',
            $config->default['username']
        );
    }

    public function testGuardRejectsUnsafeDatabaseDriver(): void
    {
        $this->assertUnsafeConfiguration(
            'database.tests.DBDriver',
            'SQLite3',
            'Unsafe testing database driver.'
        );
    }

    public function testExplicitDefaultDatabaseConnectionIsSafe(): void
    {
        $config = new Database();

        $this->assertSame(
            'resolvedesk_test',
            $config->default['database']
        );

        $this->assertSame(
            'resolvedesk_test_user',
            $config->default['username']
        );

        $db = Database::connect('default', false);

        try {
            $result = $db->query(
                "SELECT DATABASE() AS database_name,
                 SUBSTRING_INDEX(CURRENT_USER(), '@', 1) AS username"
            )->getRowArray();

            $this->assertSame(
                'resolvedesk_test',
                $result['database_name']
            );

            $this->assertSame(
                'resolvedesk_test_user',
                $result['username']
            );
        } finally {
            $db->close();
        }
    }

    public function testGuardRejectsDatabaseFailover(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage(
            'Database failover is not allowed in testing.'
        );

        new class () extends Database {
            public function __construct()
            {
                $this->tests['database'] = 'resolvedesk_test';
                $this->tests['username'] = 'resolvedesk_test_user';

                $this->tests['failover'] = [
                    [
                        'hostname' => 'db',
                        'database' => 'resolvedesk_dev',
                    ],
                ];

                parent::__construct();
            }
        };
    }

    public function testDevelopmentEnvironmentFileIsNotAccessible(): void
    {
        $this->assertFileDoesNotExist(ROOTPATH . '.env');
    }

    public function testDockerSecretsFileIsNotAccessible(): void
    {
        $this->assertFileDoesNotExist(ROOTPATH . '.env.docker');
    }

    public function testDevelopmentCredentialsAreNotAvailable(): void
    {
        $keys = [
            'database.default.password',
            'database_default_password',
            'DB_DEV_PASSWORD',
            'DB_ROOT_PASSWORD',
            'MARIADB_ROOT_PASSWORD',
        ];

        foreach ($keys as $key) {
            $available = isset($_ENV[$key])
                || isset($_SERVER[$key])
                || getenv($key) !== false;

            $this->assertFalse(
                $available,
                'Unsafe environment variable is available: ' . $key
            );
        }
    }

    private function assertUnsafeConfiguration(
        string $key,
        string $value,
        string $message
    ): void {
        $originalEnv = $_ENV;

        try {
            $_ENV[$key] = $value;

            $this->expectException(\RuntimeException::class);
            $this->expectExceptionMessage($message);

            new Database();

        } finally {
            $_ENV = $originalEnv;
        }
    }



}
