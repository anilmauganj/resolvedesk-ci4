<?php

declare(strict_types=1);

namespace Tests\Integration;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

final class AuthenticationDatabaseIntegrityTest extends CIUnitTestCase
{
    private BaseConnection $integrityDb;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('testing', ENVIRONMENT);

        $this->integrityDb = Database::connect('tests', false);

        $identity = $this->integrityDb->query(
            "SELECT DATABASE() AS database_name,
             SUBSTRING_INDEX(CURRENT_USER(), '@', 1) AS username"
        )->getRowArray();

        $this->assertSame(
            'resolvedesk_test',
            $identity['database_name']
        );

        $this->assertSame(
            'resolvedesk_test_user',
            $identity['username']
        );
    }

    protected function tearDown(): void
    {
        if (isset($this->integrityDb)) {
            $this->integrityDb->close();
        }

        parent::tearDown();
    }

    public function testUserIdIsPrimaryKey(): void
    {
        $column = $this->getColumnMetadata('users', 'id');

        $this->assertSame('PRI', $column['COLUMN_KEY']);
    }

    public function testUserIdIsUnsignedInteger(): void
    {
        $column = $this->getColumnMetadata('users', 'id');

        $this->assertSame('int', $column['DATA_TYPE']);

        $this->assertStringContainsString(
            'unsigned',
            $column['COLUMN_TYPE']
        );
    }

    public function testUserIdIsAutoIncremented(): void
    {
        $column = $this->getColumnMetadata('users', 'id');

        $this->assertStringContainsString(
            'auto_increment',
            $column['EXTRA']
        );
    }

    public function testUsernameHasUniqueIndex(): void
    {
        $this->assertUniqueIndex(
            'users',
            'username',
            ['username']
        );
    }

    public function testAuthenticationIdentityHasUniqueIndex(): void
    {
        $this->assertUniqueIndex(
            'auth_identities',
            'type_secret',
            ['type', 'secret']
        );
    }

    public function testRememberTokenSelectorHasUniqueIndex(): void
    {
        $this->assertUniqueIndex(
            'auth_remember_tokens',
            'selector',
            ['selector']
        );
    }

    public function testIdentityForeignKeyUsesCascadeDelete(): void
    {
        $this->assertUserCascadeForeignKey(
            'auth_identities'
        );
    }

    public function testGroupForeignKeyUsesCascadeDelete(): void
    {
        $this->assertUserCascadeForeignKey(
            'auth_groups_users'
        );
    }

    public function testPermissionForeignKeyUsesCascadeDelete(): void
    {
        $this->assertUserCascadeForeignKey(
            'auth_permissions_users'
        );
    }

    public function testRememberTokenForeignKeyUsesCascadeDelete(): void
    {
        $this->assertUserCascadeForeignKey(
            'auth_remember_tokens'
        );
    }

    public function testLoginHistoryHasNoUserForeignKey(): void
    {
        $this->assertNoUserForeignKey('auth_logins');
    }

    public function testTokenLoginHistoryHasNoUserForeignKey(): void
    {
        $this->assertNoUserForeignKey('auth_token_logins');
    }

    /**
     * @return array<string, mixed>
     */
    private function getColumnMetadata(
        string $table,
        string $column
    ): array {
        $result = $this->integrityDb->query(
            'SELECT DATA_TYPE, COLUMN_TYPE, COLUMN_KEY, EXTRA
             FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
             AND TABLE_NAME = ?
             AND COLUMN_NAME = ?',
            [$table, $column]
        )->getRowArray();

        $this->assertNotNull(
            $result,
            "Column {$table}.{$column} does not exist."
        );

        return $result;
    }

    /**
     * @param list<string> $expectedColumns
     */
    private function assertUniqueIndex(
        string $table,
        string $index,
        array $expectedColumns
    ): void {
        $rows = $this->integrityDb->query(
            'SELECT COLUMN_NAME, NON_UNIQUE
             FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE()
             AND TABLE_NAME = ?
             AND INDEX_NAME = ?
             ORDER BY SEQ_IN_INDEX',
            [$table, $index]
        )->getResultArray();

        $this->assertNotEmpty($rows);

        $this->assertSame(
            $expectedColumns,
            array_column($rows, 'COLUMN_NAME')
        );

        foreach ($rows as $row) {
            $this->assertSame(
                0,
                (int) $row['NON_UNIQUE']
            );
        }
    }

    private function assertUserCascadeForeignKey(
        string $table
    ): void {
        $result = $this->integrityDb->query(
            'SELECT k.REFERENCED_TABLE_NAME,
                    k.REFERENCED_COLUMN_NAME,
                    r.DELETE_RULE
             FROM information_schema.KEY_COLUMN_USAGE k
             INNER JOIN information_schema.REFERENTIAL_CONSTRAINTS r
                ON r.CONSTRAINT_SCHEMA = k.CONSTRAINT_SCHEMA
                AND r.CONSTRAINT_NAME = k.CONSTRAINT_NAME
                AND r.TABLE_NAME = k.TABLE_NAME
             WHERE k.TABLE_SCHEMA = DATABASE()
             AND k.TABLE_NAME = ?
             AND k.COLUMN_NAME = ?
             AND k.REFERENCED_TABLE_NAME IS NOT NULL',
            [$table, 'user_id']
        )->getRowArray();

        $this->assertNotNull($result);

        $this->assertSame(
            'users',
            $result['REFERENCED_TABLE_NAME']
        );

        $this->assertSame(
            'id',
            $result['REFERENCED_COLUMN_NAME']
        );

        $this->assertSame(
            'CASCADE',
            $result['DELETE_RULE']
        );
    }

    private function assertNoUserForeignKey(
        string $table
    ): void {
        $rows = $this->integrityDb->query(
            'SELECT CONSTRAINT_NAME
             FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE()
             AND TABLE_NAME = ?
             AND COLUMN_NAME = ?
             AND REFERENCED_TABLE_NAME IS NOT NULL',
            [$table, 'user_id']
        )->getResultArray();

        $this->assertSame([], $rows);
    }
}
