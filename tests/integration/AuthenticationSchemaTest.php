<?php

declare(strict_types=1);

namespace Tests\Integration;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

final class AuthenticationSchemaTest extends CIUnitTestCase
{
    private BaseConnection $schemaDb;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('testing', ENVIRONMENT);

        $this->schemaDb = Database::connect('tests', false);

        $result = $this->schemaDb->query(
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
    }

    protected function tearDown(): void
    {
        if (isset($this->schemaDb)) {
            $this->schemaDb->close();
        }

        parent::tearDown();
    }

    public function testUsersTableExists(): void
    {
        $this->assertTrue(
            $this->schemaDb->tableExists('users')
        );
    }

    public function testAuthIdentitiesTableExists(): void
    {
        $this->assertTrue(
            $this->schemaDb->tableExists('auth_identities')
        );
    }

    public function testAuthLoginsTableExists(): void
    {
        $this->assertTrue(
            $this->schemaDb->tableExists('auth_logins')
        );
    }

    public function testAuthTokenLoginsTableExists(): void
    {
        $this->assertTrue(
            $this->schemaDb->tableExists('auth_token_logins')
        );
    }

    public function testAuthRememberTokensTableExists(): void
    {
        $this->assertTrue(
            $this->schemaDb->tableExists('auth_remember_tokens')
        );
    }

    public function testAuthGroupsUsersTableExists(): void
    {
        $this->assertTrue(
            $this->schemaDb->tableExists('auth_groups_users')
        );
    }

    public function testAuthPermissionsUsersTableExists(): void
    {
        $this->assertTrue(
            $this->schemaDb->tableExists('auth_permissions_users')
        );
    }

    public function testSettingsTableExists(): void
    {
        $this->assertTrue(
            $this->schemaDb->tableExists('settings')
        );
    }

    public function testSettingsContextColumnExists(): void
    {
        $this->assertTrue(
            $this->schemaDb->tableExists('settings')
        );

        $this->assertTrue(
            $this->schemaDb->fieldExists('context', 'settings')
        );
    }

    public function testMigrationsTableExists(): void
    {
        $this->assertTrue(
            $this->schemaDb->tableExists('migrations')
        );
    }
}
