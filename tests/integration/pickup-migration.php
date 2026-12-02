<?php

$_SERVER['CI_ENVIRONMENT'] = 'testing';
ob_start();
require dirname(__DIR__, 2) . '/vendor/codeigniter4/framework/system/Test/bootstrap.php';
require dirname(__DIR__) . '/_support/PrintingMigrationTarget.php';
set_exception_handler(static function (Throwable $e): void { fwrite(STDERR, (string) $e); exit(1); });

$target = $argv[1] ?? 'portal_ma_test';
$db = PrintingMigrationTarget::connect($target);
$runner = PrintingMigrationTarget::runner($db, $target);
if ($target === 'portal_ma_test_fresh' && !$runner->setNamespace(null)->latest()) throw new RuntimeException('Fresh migration gagal.');
foreach (['2026-12-02-000003' => 'AddPrintingPickupAudit', '2026-12-02-000004' => 'LinkPrintingOfferRevision'] as $version => $class) {
    $path = APPPATH . "Database/Migrations/{$version}_{$class}.php";
    $installed = (bool) $db->table('migrations')->where('version', $version)->countAllResults();
    if (!$installed && !$runner->force($path, 'App')) throw new RuntimeException('Upgrade gagal: ' . $class);
    if (!$runner->force($path, 'App') || !$runner->force($path, 'App')) throw new RuntimeException('Rollback/reapply gagal: ' . $class);
    if ($db->table('migrations')->where('version', $version)->countAllResults() !== 1) throw new RuntimeException('Riwayat migration tidak cocok.');
    echo "PASS $target $version install/rollback/reapply\n";
}
foreach (['dp_pengambilan' => 'uq_pengambilan_spb', 'dp_penawaran' => 'uq_penawaran_pengganti'] as $table => $index) {
    if (!$db->query('SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND INDEX_NAME=? AND NON_UNIQUE=0', [$table, $index])->getRow()) {
        throw new RuntimeException('Unique index hilang: ' . $index);
    }
}
$tag = 'rev' . bin2hex(random_bytes(5));
$db->table('konsumen_tipe')->insert(['nama' => $tag]); $type = (int) $db->insertID();
$consumer = $original = $replacement = null;
try {
    $db->table('konsumen')->insert(['nama' => $tag, 'konsumen_tipe_id' => $type]); $consumer = (int) $db->insertID();
    $base = ['konsumen_id' => $consumer, 'tgl_penawaran' => '2026-12-02', 'berlaku_sampai' => '2026-12-03'];
    $db->table('dp_penawaran')->insert($base + ['no_penawaran' => $tag, 'status' => 1]); $original = (int) $db->insertID();
    $db->table('dp_penawaran')->insert($base + ['no_penawaran' => $tag . '-1', 'menggantikan_id' => $original]); $replacement = (int) $db->insertID();
    try {
        $runner->force(APPPATH . 'Database/Migrations/2026-12-02-000004_LinkPrintingOfferRevision.php', 'App');
        throw new LogicException('Rollback histori semestinya ditolak.');
    } catch (RuntimeException $e) {
        if (!str_contains($e->getMessage(), 'histori revisi')) throw $e;
    }
    if ((int) $db->table('dp_penawaran')->where('id', $replacement)->get()->getRow()->menggantikan_id !== $original) throw new RuntimeException('Histori revisi berubah.');
    echo "PASS $target rollback menolak histori revisi\n";
} finally {
    foreach ([$replacement, $original] as $id) if ($id) $db->table('dp_penawaran')->where('id', $id)->delete();
    if ($consumer) $db->table('konsumen')->where('id', $consumer)->delete();
    $db->table('konsumen_tipe')->where('id', $type)->delete();
}