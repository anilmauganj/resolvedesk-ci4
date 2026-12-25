<?php

declare(strict_types=1);

namespace Tests\Integration;

use CodeIgniter\Shield\Config\Auth;
use CodeIgniter\Shield\Config\AuthGroups;
use CodeIgniter\Test\CIUnitTestCase;

final class AuthenticationConfigTest extends CIUnitTestCase
{
    public function testSessionIsDefaultAuthenticator(): void
    {
        $config = config('Auth');

        $this->assertSame(
            'session',
            $config->defaultAuthenticator
        );
    }

    public function testOnlyRequiredAuthenticatorsAreEnabled(): void
    {
        $config = config('Auth');

        $this->assertSame(
            ['tokens', 'session'],
            array_keys($config->authenticators)
        );

        $this->assertSame(
            ['session', 'tokens'],
            $config->authenticationChain
        );
    }

    public function testMinimumPasswordLengthIsSecure(): void
    {
        $config = config('Auth');

        $this->assertSame(
            15,
            $config->minimumPasswordLength
        );
    }

    public function testRememberMeIsDisabled(): void
    {
        $config = config('Auth');

        $this->assertFalse(
            $config->sessionConfig['allowRemembering']
        );
    }

    public function testMagicLinkLoginIsDisabled(): void
    {
        $config = config('Auth');

        $this->assertFalse(
            $config->allowMagicLinkLogins
        );
    }

    public function testAuthenticationUsesEnvironmentDatabase(): void
    {
        $config = config('Auth');

        $this->assertNull($config->DBGroup);
    }

    public function testDefaultUserGroupHasNoElevatedPermissions(): void
    {
        $config = config('AuthGroups');

        $this->assertSame('user', $config->defaultGroup);
        $this->assertSame([], $config->matrix['user']);
    }

    public function testOnlyRequiredPlatformGroupsExist(): void
    {
        $config = config('AuthGroups');

        $this->assertSame(
            ['superadmin', 'user'],
            array_keys($config->groups)
        );
    }
}
