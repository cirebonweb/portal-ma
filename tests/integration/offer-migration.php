<?php

$_SERVER['CI_ENVIRONMENT'] = 'testing';
ob_start();
require dirname(__DIR__, 2) . '/vendor/codeigniter4/framework/system/Test/bootstrap.php';
require dirname(__DIR__) . '/_support/PrintingMigrationTarget.php';
set_exception_handler(static function (Throwable $e): void { fwrite(STDERR, (string) $e); exit(1); });

$target = $argv[1] ?? 'portal_ma_test';
$db = PrintingMigrationTarget::connect($target);
$runner = PrintingMigrationTarget::runner($db, $target);
$paths = [
    '2026-12-02-000005' => APPPATH . 'Database/Migrations/2026-12-02-000005_AddPrintingOfferItemSnapshot.php',
    '2026-12-02-000006' => APPPATH . 'Database/Migrations/2026-12-02-000006_AddPrintingOfferDiscountValidation.php',
];
if ($target === 'portal_ma_test_fresh') {
    foreach (['TABLES', 'ROUTINES', 'EVENTS', 'TRIGGERS'] as $kind) {
        $column = ['TABLES' => 'TABLE_SCHEMA', 'ROUTINES' => 'ROUTINE_SCHEMA', 'EVENTS' => 'EVENT_SCHEMA', 'TRIGGERS' => 'TRIGGER_SCHEMA'][$kind];
        if ($db->query("SELECT 1 FROM information_schema.$kind WHERE $column=DATABASE() LIMIT 1")->getRow()) throw new RuntimeException('Database fresh harus kosong; tidak ada objek yang dihapus oleh skrip.');
    }
    if (!$runner->setNamespace(null)->latest()) throw new RuntimeException('Fresh migration gagal.');
    echo "PASS fresh migration: $target kosong sebelum DDL\n";
}
foreach ($paths as $version => $path) {
    if (!$db->table('migrations')->where('version', $version)->countAllResults() && !$runner->force($path, 'App')) throw new RuntimeException('Upgrade gagal.');
}
foreach (array_reverse($paths) as $path) if (!$runner->force($path, 'App')) throw new RuntimeException('Rollback gagal.');
foreach ($paths as $path) if (!$runner->force($path, 'App')) throw new RuntimeException('Reapply gagal.');
$columns = $db->query("SELECT COLUMN_NAME,COLUMN_TYPE,IS_NULLABLE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='dp_penawaran_isi' AND COLUMN_NAME IN ('kategori_snapshot','rumus_snapshot')")->getResultArray();
if (count($columns) !== 2 || array_column($columns, 'COLUMN_TYPE') !== ['tinyint(1) unsigned','tinyint(1) unsigned'] || array_column($columns, 'IS_NULLABLE') !== ['YES','YES']) throw new RuntimeException('Tipe snapshot salah.');
echo "PASS $target install/rollback/reapply dan tipe snapshot\n";
$metadata = $db->query("SELECT COLUMN_NAME,COLUMN_TYPE,IS_NULLABLE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='dp_penawaran' AND COLUMN_NAME LIKE 'diskon_validasi_%' ORDER BY COLUMN_NAME")->getResultArray();
if (array_column($metadata, 'COLUMN_TYPE') !== ['datetime','int(11) unsigned'] || array_column($metadata, 'IS_NULLABLE') !== ['YES','YES']) throw new RuntimeException('Tipe metadata H07 salah.');
$fk = $db->query("SELECT UPDATE_RULE, DELETE_RULE, REFERENCED_TABLE_NAME FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=DATABASE() AND CONSTRAINT_NAME='fk_penawaran_diskon_validator'")->getRowArray();
if ($fk !== ['UPDATE_RULE' => 'CASCADE', 'DELETE_RULE' => 'RESTRICT', 'REFERENCED_TABLE_NAME' => 'users']) throw new RuntimeException('FK H07 salah.');
echo "PASS $target metadata H07 dan FK\n";