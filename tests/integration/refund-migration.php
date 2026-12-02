<?php

$_SERVER['CI_ENVIRONMENT'] = 'testing';
ob_start();
require dirname(__DIR__, 2) . '/vendor/codeigniter4/framework/system/Test/bootstrap.php';
require dirname(__DIR__) . '/_support/PrintingMigrationTarget.php';
set_exception_handler(static function (Throwable $e): void { fwrite(STDERR, (string) $e); exit(1); });

$db = PrintingMigrationTarget::connect('portal_ma_test');
$runner = PrintingMigrationTarget::runner($db, 'portal_ma_test');
$path = APPPATH . 'Database/Migrations/2026-12-02-000002_AddPrintingRefundBasis.php';
$check = static function (bool $ok, string $label): void {
    if (!$ok) throw new RuntimeException($label);
    echo "PASS $label\n";
};
$reject = static function (callable $fn, string $message) use ($check): void {
    try { $fn(); } catch (Throwable $e) { $check(str_contains($e->getMessage(), $message), $message); return; }
    throw new RuntimeException('Unexpected success: ' . $message);
};
$count = static fn (string $table): int => (int) $db->query("SELECT COUNT(*) AS n FROM $table")->getRow()->n;
$installed = (bool) $db->query("SELECT 1 FROM migrations WHERE version='2026-12-02-000002' LIMIT 1")->getRow();
if ($installed) $check($runner->force($path, 'App'), 'empty rollback on verified test database');
$tag = 'rm' . bin2hex(random_bytes(3));
$db->table('users')->insert(['username' => $tag, 'active' => 1]); $actor = $db->insertID();
$db->table('konsumen_tipe')->insert(['nama' => $tag]); $type = $db->insertID();
$db->table('konsumen')->insert(['nama' => $tag, 'konsumen_tipe_id' => $type]); $consumer = $db->insertID();
$ids = [];
try {
    foreach (['a', 'b'] as $suffix) {
        $db->table('dp_nota')->insert(['konsumen_id' => $consumer, 'no_nota' => $tag . $suffix, 'tgl_nota' => '1006-01-01', 'total' => 100]);
        $ids[] = $db->insertID();
    }
    $db->table('dp_nota_bayar')->insert(['nota_id' => $ids[0], 'tgl_bayar' => '1006-01-01', 'uang_bayar' => 150]);
    $refund = ['nota_id' => $ids[0], 'tgl_refund' => '1006-01-01', 'nominal' => 10, 'metode_refund' => 0, 'status_setor' => 1, 'user_id' => $actor];
    $db->table('dp_nota_refund')->insert($refund); $legacy = $db->insertID();
    $getNota = static fn () => $db->table('dp_nota')->where('id', $ids[0])->get()->getRowArray();
    $before = $getNota();
    $check($runner->force($path, 'App'), 'upgrade on verified portal_ma_test');
    $check($count('dp_nota_refund_dasar') === 0 && $db->table('dp_nota_refund')->where('id', $legacy)->get()->getRow()->dasar_id === null
        && $getNota() === $before, 'no synthetic backfill or balance change');
    $check($runner->force($path, 'App') && $getNota() === $before, 'rollback preserves existing refund and balances');
    $check($runner->force($path, 'App'), 'reapply migration');
    $basis = ['nota_id' => $ids[0], 'total_sebelum' => 125, 'total_sesudah' => 100, 'bayar_saat_edit' => 150, 'nominal' => 25, 'user_id' => $actor, 'created_at' => '2006-01-01 12:00:00'];
    $db->table('dp_nota_refund_dasar')->insert($basis); $basisId = $db->insertID();
    $check($getNota() === $before, 'basis alone does not change balance');
    $reject(fn () => $runner->force($path, 'App'), 'Rollback dasar refund ditolak');
    $raw = $db->connID;
    $reject(fn () => $raw->query("UPDATE dp_nota_refund_dasar SET nominal=50 WHERE id=$basisId"), 'ck_refund_dasar_nominal');
    $reject(fn () => $raw->query("UPDATE dp_nota_refund SET dasar_id=$basisId,nota_id={$ids[1]} WHERE id=$legacy"), 'foreign key constraint');
    foreach ([7, 18] as $amount) $db->table('dp_nota_refund')->insert(array_replace($refund, ['dasar_id' => $basisId, 'nominal' => $amount]));
    $check($db->table('dp_nota_refund')->where('dasar_id', $basisId)->countAllResults() === 2, 'one basis supports multiple actual refunds');
    $reject(fn () => $raw->query("DELETE FROM dp_nota_refund_dasar WHERE id=$basisId"), 'foreign key constraint');
} finally {
    if ($ids) {
        foreach (['dp_nota_refund', 'dp_nota_refund_dasar', 'dp_nota_bayar'] as $table) {
            if ($db->query('SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?', [$table])->getRow()) $db->table($table)->whereIn('nota_id', $ids)->delete();
        }
        $db->table('dp_nota')->whereIn('id', $ids)->delete();
    }
    $db->table('konsumen')->where('id', $consumer)->delete();
    $db->table('konsumen_tipe')->where('id', $type)->delete();
    $db->table('users')->where('id', $actor)->delete();
}