<?php

declare(strict_types=1);

namespace Tests\Integration;

use CodeIgniter\Test\CIUnitTestCase;
use Config\Cookie;
use Config\Filters;
use Config\Security;
use Config\Session;

final class WebSecurityConfigTest extends CIUnitTestCase
{
    public function testSessionBasedCsrfProtectionIsEnabled(): void
    {
        $config = config(Security::class);

        $this->assertSame('session', $config->csrfProtection);
    }

    public function testCsrfTokenRandomizationIsEnabled(): void
    {
        $config = config(Security::class);

        $this->assertTrue($config->tokenRandomize);
    }

    public function testCsrfTokenRegenerationIsEnabled(): void
    {
        $config = config(Security::class);

        $this->assertTrue($config->regenerate);
    }

    public function testGlobalCsrfFilterIsEnabled(): void
    {
        $config = config(Filters::class);

        $this->assertContains('csrf', $config->globals['before']);
    }

    public function testInvalidCharactersFilterIsEnabled(): void
    {
        $config = config(Filters::class);

        $this->assertContains('invalidchars', $config->globals['before']);
    }

    public function testSecureHeadersFilterIsEnabled(): void
    {
        $config = config(Filters::class);

        $this->assertContains('secureheaders', $config->globals['after']);
    }

    public function testCookiesAreHttpOnly(): void
    {
        $config = config(Cookie::class);

        $this->assertTrue($config->httponly);
    }

    public function testCookieSameSitePolicyIsSecure(): void
    {
        $config = config(Cookie::class);

        $this->assertSame('Lax', $config->samesite);
    }

    public function testSessionExpirationIsConfigured(): void
    {
        $config = config(Session::class);

        $this->assertSame(7200, $config->expiration);
    }

    public function testSessionIdRegenerationIsConfigured(): void
    {
        $config = config(Session::class);

        $this->assertSame(300, $config->timeToUpdate);
    }
}
