<?php

$reportDate = '1004-02-09';
if ($pdo->query("SELECT COUNT(*) FROM dp_laporan WHERE tanggal='$reportDate'")->fetchColumn()) throw new RuntimeException('Report date occupied');
$reportTag = 'rh' . bin2hex(random_bytes(3));
$pdo->prepare('INSERT INTO konsumen_tipe(nama) VALUES(?)')->execute([$reportTag]); $reportType = (int) $pdo->lastInsertId();
$pdo->prepare('INSERT INTO konsumen(konsumen_tipe_id,nama) VALUES(?,?)')->execute([$reportType, 'Nama Master Kini']); $reportConsumer = (int) $pdo->lastInsertId();
$pdo->prepare('INSERT INTO dp_nota(konsumen_id,no_nota,tgl_nota,total) VALUES(?,?,?,200)')->execute([$reportConsumer, $reportTag, $reportDate]); $reportNota = (int) $pdo->lastInsertId();
try {
    $pdo->exec("INSERT INTO dp_laporan(tanggal,shift) VALUES('$reportDate',2)"); $reportId = (int) $pdo->lastInsertId();
    $pdo->exec("INSERT INTO dp_laporan_isi(laporan_id,nota_id,nama,metode_bayar,status_bayar,pemasukan) VALUES($reportId,$reportNota,'Snapshot Lama',0,1,100),($reportId,$reportNota,NULL,1,2,100)");
    $pdo->exec('SET @portal_ma_import_legacy=1');
    try {
        $pdo->exec("INSERT INTO dp_laporan(tanggal,shift,is_legacy,status,pemasukan) VALUES('$reportDate',0,1,2,18446744073709551615)"); $legacyId = (int) $pdo->lastInsertId();
        $pdo->exec("INSERT INTO dp_laporan_isi(laporan_id,nota_id,no_referensi_legacy,nama,is_legacy) VALUES($legacyId,$reportNota,'MDE-001','Nama MDE',1),($legacyId,$reportNota,'MDE-002',NULL,1)");
    } finally { $pdo->exec('SET @portal_ma_import_legacy=0'); }
    $prefix = '/printing/laporan/';
    [$code,, $body] = request($sessions['cs'], $prefix . 'detail/' . $reportId);
    check($code === 200 && str_contains($body, 'Snapshot Lama') && str_contains($body, 'Nama Master Kini (nama master saat ini)') && str_contains($body, '1004-02-10'), 'report snapshot, explicit fallback and shift 2 deposit date');
    [$code,, $body] = request($sessions['manajemen'], $prefix . 'detail/' . $legacyId);
    check($code === 200 && str_contains($body, 'MDE-001') && str_contains($body, 'Nama MDE') && !str_contains($body, 'Nama Master Kini') && !str_contains($body, 'report-action'), 'legacy reference and name preserved; read only');
    $grid = post($sessions['cs'], $prefix . 'tabel', ['draw' => '1', 'start' => '0', 'length' => '10', 'awal' => $reportDate, 'akhir' => $reportDate, 'shift' => '0']);
    check($grid['recordsFiltered'] === 1 && $grid['data'][0][1] === 'Legacy' && $grid['data'][0][3] === '18446744073709551615', 'DataTables filters Legacy and JSON preserves unsigned BIGINT');
    check(request($sessions['cs'], $prefix . 'serah/' . $reportId, ['nominal_setor_aktual' => '100'], false)[0] !== 200, 'report CSRF enforced');
    check(request($sessions['cs'], $prefix . 'terima/' . $reportId, ['unused' => '1'])[0] === 403, 'report H16 denied to CS');
    check(request($sessions['manajemen'], $prefix . 'tahu/' . $reportId, ['unused' => '1'])[0] === 422, 'H17 rejected while open');
    check(request($sessions['manajemen'], $prefix . 'buka/' . $legacyId, ['alasan' => 'uji'])[0] === 422, 'legacy mutation rejected');
    check(post($sessions['cs'], $prefix . 'serah/' . $reportId, ['nominal_setor_aktual' => '100'])['success'], 'H15 submits actual');
    check(post($sessions['admin_keuangan'], $prefix . 'terima/' . $reportId, ['unused' => '1'])['success'], 'H16 locks without H17');
    check(post($sessions['supervisor'], $prefix . 'tahu/' . $reportId, ['unused' => '1'])['success'], 'H17 records on locked report');
    check(post($sessions['manajemen'], $prefix . 'buka/' . $reportId, ['alasan' => 'Koreksi fixture'])['success'], 'H18 reopens locked report');
    [$code,, $body] = request($sessions['cs'], '/printing/log-laporan');
    check($code === 200 && str_contains($body, 'Koreksi fixture') && str_contains($body, 'lama_nominal_setor_aktual'), 'report log shows reason and archived metadata');
    if (getenv('PORTAL_BROWSER_MODULE') && getenv('PORTAL_BROWSER_EXECUTABLE')) {
        $env = array_merge($environment, ['PORTAL_BROWSER_CS' => $accounts['cs'][1], 'PORTAL_BROWSER_MANAGEMENT' => $accounts['manajemen'][1],
            'PORTAL_BROWSER_PASSWORD' => $password, 'PORTAL_REPORT_DATE' => $reportDate, 'PORTAL_REPORT_ID' => (string) $reportId]);
        $process = proc_open(['node', "$root/tests/http/report-browser.cjs"], [STDIN, STDOUT, STDERR], $pipes, $root, $env);
        check(is_resource($process) && proc_close($process) === 0, 'Edge report list, filters, handoff, acknowledgement, lock, reopen');
    }
} finally {
    $pdo->exec('SET @portal_ma_import_legacy=1');
    try { $pdo->exec("DELETE FROM dp_laporan_isi WHERE nota_id=$reportNota"); }
    finally { $pdo->exec('SET @portal_ma_import_legacy=0'); }
    $pdo->exec("DELETE FROM dp_laporan WHERE tanggal='$reportDate'");
    $pdo->exec("DELETE FROM dp_nota WHERE id=$reportNota");
    $pdo->exec("DELETE FROM konsumen WHERE id=$reportConsumer");
    $pdo->exec("DELETE FROM konsumen_tipe WHERE id=$reportType");
}