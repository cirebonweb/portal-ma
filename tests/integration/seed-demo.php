<?php

// Fixed target: never pass a schema from argv or load transactions into .env's database.
if (getenv('PORTAL_SEED_PRINTING_DEMO') !== 'portal_ma_test') throw new RuntimeException('Opt-in portal_ma_test required.');
foreach ([
    'CI_ENVIRONMENT' => 'development',
    'database.default.hostname' => '127.0.0.1',
    'database.default.port' => '3306',
    'database.default.database' => 'portal_ma_test',
    'database.default.username' => getenv('PORTAL_TEST_DB_USER') ?: 'root',
    'database.default.password' => getenv('PORTAL_TEST_DB_PASSWORD') ?: '',
    'database.default.strictOn' => 'true',
] as $key => $value) {
    $_ENV[$key] = $_SERVER[$key] = $value;
    putenv("$key=$value");
}
$_SERVER['argv'] = [dirname(__DIR__, 2) . '/spark', 'db:seed', 'PrintingDemoSeeder'];
$_SERVER['argc'] = count($_SERVER['argv']);
require $_SERVER['argv'][0];