<?php

namespace Config;

use CodeIgniter\Database\Config;

/**
 * Database Configuration
 */
class Database extends Config
{
    /**
     * Database migrations and seeds directory.
     */
    public string $filesPath = APPPATH . 'Database' . DIRECTORY_SEPARATOR;

    /**
     * Default database connection group.
     */
    public string $defaultGroup = 'default';

    /**
     * Application database connection.
     *
     * @var array<string, mixed>
     */
    public array $default = [
        'DSN'          => '',
        'hostname'     => 'localhost',
        'username'     => '',
        'password'     => '',
        'database'     => '',
        'DBDriver'     => 'MySQLi',
        'DBPrefix'     => '',
        'pConnect'     => false,
        'DBDebug'      => true,
        'charset'      => 'utf8mb4',
        'DBCollat'     => 'utf8mb4_unicode_ci',
        'swapPre'      => '',
        'encrypt'      => false,
        'compress'     => false,
        'strictOn'     => true,
        'failover'     => [],
        'port'         => 3306,
        'numberNative' => false,
        'foundRows'    => false,
        'dateFormat'   => [
            'date'     => 'Y-m-d',
            'datetime' => 'Y-m-d H:i:s',
            'time'     => 'H:i:s',
        ],
    ];

    /**
     * Isolated database connection for automated testing.
     *
     * @var array<string, mixed>
     */
    public array $tests = [
        'DSN'          => '',
        'hostname'     => 'localhost',
        'username'     => '',
        'password'     => '',
        'database'     => '',
        'DBDriver'     => 'MySQLi',
        'DBPrefix'     => '',
        'pConnect'     => false,
        'DBDebug'      => true,
        'charset'      => 'utf8mb4',
        'DBCollat'     => 'utf8mb4_unicode_ci',
        'swapPre'      => '',
        'encrypt'      => false,
        'compress'     => false,
        'strictOn'     => true,
        'failover'     => [],
        'port'         => 3306,
        'numberNative' => false,
        'foundRows'    => false,
        'dateFormat'   => [
            'date'     => 'Y-m-d',
            'datetime' => 'Y-m-d H:i:s',
            'time'     => 'H:i:s',
        ],
    ];

    /**
     * Configure database connection based on environment.
     */
    public function __construct()
    {
        parent::__construct();

        if (ENVIRONMENT === 'testing') {
            $this->defaultGroup = 'tests';

            // Prevent accidental use of an incorrect database.
            if ($this->tests['database'] !== 'resolvedesk_test') {
                throw new \RuntimeException(
                    'Unsafe testing database configuration.'
                );
            }

            // Ensure tests use the dedicated database user.
            if ($this->tests['username'] !== 'resolvedesk_test_user') {
                throw new \RuntimeException(
                    'Unsafe testing database user.'
                );
            }

            // Prevent DSN from overriding connection settings.
            if (!empty($this->tests['DSN'])) {
                throw new \RuntimeException(
                    'DSN is not allowed for testing database.'
                );
            }

            // Enforce the supported testing database driver.
            if ($this->tests['DBDriver'] !== 'MySQLi') {
                throw new \RuntimeException(
                    'Unsafe testing database driver.'
                );
            }


            // Prevent alternative database connections during testing.
            if (!empty($this->tests['failover'])) {
                throw new \RuntimeException(
                    'Database failover is not allowed in testing.'
                );
            }

            // Prevent explicit default connections from using
            // development database configuration.
            $this->default = $this->tests;
        }
    }
}
