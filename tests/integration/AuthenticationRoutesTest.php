<?php

declare(strict_types=1);

namespace Tests\Integration;

use CodeIgniter\Test\CIUnitTestCase;

final class AuthenticationRoutesTest extends CIUnitTestCase
{
    public function testLoginPageRouteExists(): void
    {
        $routes = service('routes');
        $routes->loadRoutes();

        $this->assertArrayHasKey(
            'login',
            $routes->getRoutes('GET')
        );
    }

    public function testLoginSubmissionRouteExists(): void
    {
        $routes = service('routes');
        $routes->loadRoutes();

        $this->assertArrayHasKey(
            'login',
            $routes->getRoutes('POST')
        );
    }

    public function testRegistrationPageRouteExists(): void
    {
        $routes = service('routes');
        $routes->loadRoutes();

        $this->assertArrayHasKey(
            'register',
            $routes->getRoutes('GET')
        );
    }

    public function testRegistrationSubmissionRouteExists(): void
    {
        $routes = service('routes');
        $routes->loadRoutes();

        $this->assertArrayHasKey(
            'register',
            $routes->getRoutes('POST')
        );
    }

    public function testLogoutUsesPostMethod(): void
    {
        $routes = service('routes');
        $routes->loadRoutes();

        $this->assertArrayHasKey(
            'logout',
            $routes->getRoutes('POST')
        );
    }

    public function testGetLogoutRouteIsNotRegistered(): void
    {
        $routes = service('routes');
        $routes->loadRoutes();

        $this->assertArrayNotHasKey(
            'logout',
            $routes->getRoutes('GET')
        );
    }

    public function testDashboardRouteExists(): void
    {
        $routes = service('routes');
        $routes->loadRoutes();

        $this->assertArrayHasKey(
            'dashboard',
            $routes->getRoutes('GET')
        );
    }

    public function testMagicLinkRoutesAreNotRegistered(): void
    {
        $routes = service('routes');
        $routes->loadRoutes();

        $this->assertArrayNotHasKey(
            'login/magic-link',
            $routes->getRoutes('GET')
        );

        $this->assertArrayNotHasKey(
            'login/magic-link',
            $routes->getRoutes('POST')
        );

        $this->assertArrayNotHasKey(
            'login/verify-magic-link',
            $routes->getRoutes('GET')
        );
    }
}
