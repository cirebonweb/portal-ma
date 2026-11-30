<?php

// Standalone MySQL test: tidak mengganti tests SQLite atau menarget database default.
$_SERVER['CI_ENVIRONMENT'] = 'testing';
require dirname(__DIR__, 2) . '/vendor/codeigniter4/framework/system/Test/bootstrap.php';
$config = config('Database');
$connection = array_replace($config->default, [
    'hostname' => getenv('PORTAL_TEST_DB_HOST') ?: '127.0.0.1', 'username' => getenv('PORTAL_TEST_DB_USER') ?: 'root',
    'password' => getenv('PORTAL_TEST_DB_PASSWORD') ?: '', 'database' => 'portal_ma_test', 'DBDriver' => 'MySQLi', 'DBPrefix' => '',
]);
$db = \Config\Database::connect($connection, false);
if ($db->query('SELECT DATABASE() AS nama')->getRow()->nama !== 'portal_ma_test') throw new RuntimeException('Unsafe test target');
$db->transBegin();
try {
    $seeder = new \App\Database\Seeds\PrintingMasterDevelopmentSeeder($config, $db);
    $seeder->run();
    $tables = ['konsumen_tipe', 'konsumen', 'mesin_tipe', 'dp_bahan_jenis', 'dp_bahan_jenis_mesin_tipe', 'dp_produk', 'dp_finishing'];
    $before = [];
    foreach ($tables as $table) $before[$table] = $db->table($table)->countAllResults();
    $seeder->run();
    foreach ($tables as $table) {
        if ($before[$table] !== $db->table($table)->countAllResults()) throw new RuntimeException('Seeder not idempotent: ' . $table);
    }
    echo "SUCCESS seeder idempotent on portal_ma_test; rollback fixtures\n";
} finally {
    $db->transRollback();
    $db->close();
}