<?php

$_SERVER['CI_ENVIRONMENT'] = 'testing';
ob_start();
require dirname(__DIR__, 2) . '/vendor/codeigniter4/framework/system/Test/bootstrap.php';
require dirname(__DIR__) . '/_support/PrintingMigrationTarget.php';
set_exception_handler(static function (Throwable $e): void { fwrite(STDERR, (string) $e); exit(1); });

$target = $argv[1] ?? 'portal_ma_test';
$action = $argv[2] ?? 'verify';
$db = $target === 'portal_ma' && $action === 'verify'
    ? \Config\Database::connect('default', false) : PrintingMigrationTarget::connect($target);
$runner = PrintingMigrationTarget::runner($db, $target);
$path = APPPATH . 'Database/Migrations/2026-12-02-000001_WidenPrintingMoney.php';
$assert = static function (bool $ok, string $label): void {
    if (!$ok) throw new RuntimeException('FAIL ' . $label);
    echo "PASS $label\n";
};
$one = static fn (string $sql) => array_values($db->query($sql)->getRowArray())[0];
$mode = (string) $one('SELECT @@SESSION.sql_mode');
$version = static fn () => (int) $one("SELECT COUNT(*) FROM migrations WHERE version='2026-12-02-000001'");

if ($action === 'fresh') {
    $assert($target === 'portal_ma_test_fresh' && (int) $one('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()') === 0, 'fresh target empty');
    $assert($runner->setNamespace(null)->latest(), 'fresh all namespaces');
} elseif ($action === 'rebuild') {
    $assert($target === 'portal_ma_test_fresh', 'rebuild isolated target');
    $assert($db->query('DROP DATABASE `portal_ma_test_fresh`') && $db->query('CREATE DATABASE `portal_ma_test_fresh` CHARACTER SET utf8mb4'), 'rebuild schema');
    $db->close();
    $db = PrintingMigrationTarget::connect($target);
    $runner = PrintingMigrationTarget::runner($db, $target);
    $one = static fn (string $sql) => array_values($db->query($sql)->getRowArray())[0];
    $version = static fn () => (int) $one("SELECT COUNT(*) FROM migrations WHERE version='2026-12-02-000001'");
    $assert($runner->setNamespace(null)->latest(), 'rebuild all namespaces');
} elseif ($action === 'upgrade') {
    $assert($target === 'portal_ma_test' && $version() === 0, 'baseline has no capacity migration');
    $assert($runner->force($path, 'App'), 'upgrade capacity');
} elseif ($action === 'cycle') {
    $assert($version() === 1 && $runner->force($path, 'App') && $version() === 0, 'rollback capacity');
    $assert(str_starts_with((string) $one("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='dp_nota' AND COLUMN_NAME='bayar'"), 'int'), 'rollback INT column');
    $assert((int) $one("SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE() AND ACTION_STATEMENT LIKE '%DECIMAL(38,0)%'") === 0, 'rollback baseline trigger definitions');
    $assert($runner->force($path, 'App'), 'reapply capacity');
} elseif (!in_array($action, ['verify', 'integrity'], true)) {
    throw new InvalidArgumentException('Gunakan upgrade, fresh, cycle atau verify.');
}

if ($action === 'integrity') {
    $assert($target === 'portal_ma_test', 'integrity test target');
    $db->transException(true);
    $reject = static function (callable $work, string $message) use ($assert): void {
        try { $work(); } catch (Throwable $e) {
            $assert(str_contains($e->getMessage(), $message), $message);
            return;
        }
        throw new RuntimeException('Unexpected success: ' . $message);
    };
    $reject(fn () => PrintingMigrationTarget::runner($db, 'portal_ma'), 'Target aktual tidak cocok');
    $db->transBegin();
    try {
        $db->query("INSERT INTO konsumen_tipe(nama) VALUES('R9D-capacity')"); $type = $db->insertID();
        $db->query("INSERT INTO konsumen(konsumen_tipe_id,nama) VALUES(?,'R9D-capacity')", [$type]); $consumer = $db->insertID();
        $db->query("INSERT INTO dp_nota(konsumen_id,no_nota,tgl_nota,total) VALUES(?,'R9Dcap','2026-12-01',4294967295)", [$consumer]); $nota = $db->insertID();
        $db->query("INSERT INTO dp_nota_bayar(nota_id,urutan,tgl_bayar,uang_bayar) VALUES(?,1,'2026-12-01',4294967295)", [$nota]);
        $bayar = $db->insertID();
        $assert((string) $one("SELECT bayar FROM dp_nota WHERE id=$nota") === '4294967295' && (int) $one("SELECT sisa FROM dp_nota WHERE id=$nota") === 0, 'nota above signed INT');
        $reject(fn () => $runner->force($path, 'App'), 'Rollback kapasitas ditolak');
        $assert($version() === 1 && (string) $one("SELECT bayar FROM dp_nota WHERE id=$nota") === '4294967295', 'blocked rollback left fixture and history unchanged');
        $db->query("INSERT INTO dp_laporan(tanggal,shift) VALUES('1001-12-01',1)"); $report = $db->insertID();
        $db->query("INSERT INTO dp_laporan_isi(laporan_id,nota_id,nota_bayar_id,metode_bayar,pemasukan) VALUES(?,?,?,0,4294967295),(?,?,NULL,0,10)", [$report,$nota,$bayar,$report,$nota]);
        $db->query("UPDATE dp_laporan SET nominal_setor_aktual=1 WHERE id=?", [$report]);
        $assert((string) $one("SELECT pemasukan FROM dp_laporan WHERE id=$report") === '4294967305' && (string) $one("SELECT tunai FROM dp_laporan WHERE id=$report") === '4294967305' && (string) $one("SELECT selisih_setor FROM dp_laporan WHERE id=$report") === '-4294967304', 'unsigned and signed shift totals, negative variance');
        $db->query("INSERT INTO dp_laporan_isi(laporan_id,metode_bayar,pengeluaran,pemasukan) VALUES(?,1,4294967295,0),(?,1,20,0)", [$report,$report]);
        $assert((string) $one("SELECT pendapatan FROM dp_laporan WHERE id=$report") === '-10', 'negative net revenue');
        $db->query('SET @portal_ma_import_legacy=1');
        $db->query("INSERT INTO dp_nota(konsumen_id,no_nota,tgl_nota,total,bayar,legacy_bayar,sisa,is_legacy) VALUES(?,'R9Dlegacy','2026-12-01',4294967295,3000000000,3000000000,1294967295,1)", [$consumer]); $legacy = $db->insertID();
        $db->query("INSERT INTO dp_nota_bayar(nota_id,tgl_bayar,uang_bayar,is_legacy) VALUES(?,'2026-12-01',50,1)", [$legacy]);
        $db->query("INSERT INTO dp_laporan(tanggal,shift,is_legacy,pemasukan,pendapatan) VALUES('1001-12-02',0,1,5000000000,-3)"); $oldReport = $db->insertID();
        $db->query('SET @portal_ma_import_legacy=0');
        $db->query("INSERT INTO dp_nota_bayar(nota_id,tgl_bayar,uang_bayar) VALUES(?,'2026-12-01',100)", [$legacy]);
        $db->query("UPDATE dp_laporan SET keterangan='metadata only' WHERE id=?", [$oldReport]);
        $assert((string) $one("SELECT bayar FROM dp_nota WHERE id=$legacy") === '3000000100' && (string) $one("SELECT pemasukan FROM dp_laporan WHERE id=$oldReport") === '5000000000' && (int) $one("SELECT pendapatan FROM dp_laporan WHERE id=$oldReport") === -3, 'legacy anchor and report snapshot');
        // mysqli transaction exceptions auto-roll back; use MariaDB driver directly for statement-local failures.
        $raw = $db->connID;
        $reject(fn () => $raw->query("UPDATE dp_laporan SET nominal_setor_aktual=18446744073709551615 WHERE id=$report"), 'Agregat laporan melampaui kapasitas');
        $reject(fn () => $raw->query("INSERT INTO dp_nota_bayar(nota_id,tgl_bayar,uang_bayar) VALUES($nota,'2026-12-01',4294967295),($nota,'2026-12-01',1)"), 'Saldo atau selisih nota melampaui kapasitas');
        $reject(fn () => $raw->query("INSERT INTO dp_laporan_isi(laporan_id,nota_bayar_id) VALUES($report,$bayar)"), 'Duplicate entry');
        $reject(fn () => $raw->query("INSERT INTO dp_laporan_isi(laporan_id,nota_id) VALUES($report,0)"), 'foreign key constraint');
        $assert((int) $one("SELECT COUNT(*) FROM dp_nota_bayar WHERE nota_id=$nota") === 1 && (string) $one("SELECT bayar FROM dp_nota WHERE id=$nota") === '4294967295' && (int) $one("SELECT nominal_setor_aktual FROM dp_laporan WHERE id=$report") === 1, 'overflow rolled back whole statements');
    } finally {
        $db->query('SET @portal_ma_import_legacy=0');
        $db->transRollback();
    }
}

$assert((string) $one('SELECT @@SESSION.sql_mode') === $mode, 'session SQL mode restored');
$assert($version() === 1, 'migration history registered');
$assert((int) $one("SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE() AND FIND_IN_SET('STRICT_ALL_TABLES',SQL_MODE)") === 16, '16 strict triggers');
foreach (['nota_saldo', 'laporan_agregat'] as $asset) {
    $sql = file_get_contents(ROOTPATH . "sql/trg_dp_{$asset}_v2.sql");
    foreach (explode('$$', $sql) as $statement) {
        if (!preg_match('/CREATE TRIGGER (\w+).*?(BEGIN.*END)\s*$/si', trim($statement), $m)) continue;
        $actual = $db->query('SELECT ACTION_STATEMENT FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE() AND TRIGGER_NAME=?', [$m[1]])->getRow()->ACTION_STATEMENT;
        $normalize = static fn (string $s) => preg_replace('/\s+/', ' ', trim($s));
        $assert($normalize($actual) === $normalize($m[2]), $m[1] . ' definition');
    }
}