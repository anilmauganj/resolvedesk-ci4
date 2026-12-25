<?php

declare(strict_types=1);

namespace Tests\Integration;

use CodeIgniter\Test\CIUnitTestCase;
use Config\App;
use Config\Cookie;
use Config\Routing;

final class ProductionSecurityConfigTest extends CIUnitTestCase
{
    public function testAutomaticRoutingIsDisabled(): void
    {
        $config = config(Routing::class);

        $this->assertFalse($config->autoRoute);
    }

    public function testTestingEnvironmentDoesNotForceHttps(): void
    {
        $config = config(App::class);

        $this->assertSame('testing', ENVIRONMENT);
        $this->assertFalse($config->forceGlobalSecureRequests);
    }

    public function testTestingEnvironmentAllowsHttpCookies(): void
    {
        $config = config(Cookie::class);

        $this->assertFalse($config->secure);
    }

    public function testCookiesRemainHttpOnly(): void
    {
        $config = config(Cookie::class);

        $this->assertTrue($config->httponly);
    }



    public function testProductionForcesHttps(): void
    {
        $this->assertTrue(
            $this->readProductionSecuritySetting(
                'App',
                'forceGlobalSecureRequests'
            )
        );
    }

    public function testProductionRequiresSecureCookies(): void
    {
        $this->assertTrue(
            $this->readProductionSecuritySetting(
                'Cookie',
                'secure'
            )
        );
    }

    private function readProductionSecuritySetting(
        string $configClass,
        string $property
    ): bool {
        $script = sprintf(
            'define("ENVIRONMENT", "production");
        require "vendor/autoload.php";
        require "app/Config/%1$s.php";
        $class = new ReflectionClass("Config\\\\%1$s");
        echo json_encode($class->getDefaultProperties()["%2$s"]);',
            $configClass,
            $property
        );

        $command = escapeshellarg(PHP_BINARY)
            . ' -r '
            . escapeshellarg($script);

        $output = [];
        $exitCode = 0;

        exec($command, $output, $exitCode);

        $this->assertSame(0, $exitCode);

        return json_decode(
            implode("\n", $output),
            true,
            512,
            JSON_THROW_ON_ERROR
        ) === true;
    }



}
