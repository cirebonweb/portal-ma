<?php

// Penyiapan master seeder untuk browser; target tidak berasal dari argumen bebas.
$_SERVER['CI_ENVIRONMENT'] = 'testing';
require dirname(__DIR__, 2) . '/vendor/codeigniter4/framework/system/Test/bootstrap.php';
set_exception_handler(static function (Throwable $e): void { fwrite(STDERR, (string) $e); exit(1); });
$config = config('Database');
$db = \Config\Database::connect(array_replace($config->default, ['hostname' => getenv('PORTAL_TEST_DB_HOST') ?: '127.0.0.1', 'username' => getenv('PORTAL_TEST_DB_USER') ?: 'root', 'password' => getenv('PORTAL_TEST_DB_PASSWORD') ?: '', 'database' => 'portal_ma_test', 'DBDriver' => 'MySQLi', 'DBPrefix' => '']), false);
if ($db->query('SELECT DATABASE() AS n')->getRow()->n !== 'portal_ma_test') throw new RuntimeException('Unsafe target');
(new \App\Database\Seeds\PrintingMasterDevelopmentSeeder($config, $db))->run();
echo "SUCCESS master seed portal_ma_test\n";