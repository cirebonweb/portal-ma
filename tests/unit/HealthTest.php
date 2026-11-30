<?php

use CodeIgniter\Test\CIUnitTestCase;
use Config\App;

/**
 * @internal
 */
final class HealthTest extends CIUnitTestCase
{
    public function testIsDefinedAppPath(): void
    {
        $this->assertTrue(defined('APPPATH'));
    }

    public function testBaseUrlHasBeenSet(): void
    {
        $config = new App(); // BaseConfig memuat konfigurasi efektif dari environment.
        $this->assertTrue(
            service('validation')->check($config->baseURL, 'valid_url'),
            'baseURL efektif "' . $config->baseURL . '" tidak valid.',
        );
        $this->assertContains(parse_url($config->baseURL, PHP_URL_SCHEME), ['http', 'https']);
        $this->assertNotEmpty(parse_url($config->baseURL, PHP_URL_HOST));
    }
}
