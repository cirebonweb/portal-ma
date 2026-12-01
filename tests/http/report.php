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
    $readRevision = static function (string $cookie, string $filter = '') use ($prefix, $reportId): string {
        [$code,, $html] = request($cookie, $prefix . 'detail/' . $reportId . $filter);
        if ($code !== 200 || !preg_match('/name="revision" value="([a-f0-9]{64})"/', $html, $match)) throw new RuntimeException('Revision unavailable');
        return $match[1];
    };
    $openRevision = $readRevision($sessions['cs']);
    [$code,, $filtered] = request($sessions['cs'], $prefix . 'detail/' . $reportId . '?metode_bayar=1&status_bayar=2');
    check($code === 200 && !str_contains($filtered, 'Snapshot Lama') && str_contains($filtered, 'Nama Master Kini (nama master saat ini)')
        && preg_match('/Pemasukan bruto<\/dt>\s*<dd>200<\/dd>/', $filtered)
        && $readRevision($sessions['cs'], '?metode_bayar=1&status_bayar=2') === $openRevision, 'detail filters snapshot without changing official header or revision');
    [$code,, $home] = request($sessions['developer'], '/');
    check($code === 200 && !str_contains($home, '>Laporan Harian<'), 'report sidebar requires module access even on development allowlist');
    [$code,, $home] = request($sessions['cs'], '/');
    check($code === 200 && str_contains($home, '/printing/log-laporan') && str_contains($home, '/printing/laporan'), 'CS home renders both report sidebar routes');
    [$code,, $body] = request($sessions['manajemen'], $prefix . 'detail/' . $legacyId);
    check($code === 200 && str_contains($body, 'MDE-001') && str_contains($body, 'Nama MDE') && !str_contains($body, 'Nama Master Kini') && !str_contains($body, 'report-action'), 'legacy reference and name preserved; read only');
    $grid = post($sessions['cs'], $prefix . 'tabel', ['draw' => '1', 'start' => '0', 'length' => '10', 'awal' => $reportDate, 'akhir' => $reportDate, 'shift' => '0']);
    check($grid['recordsFiltered'] === 1 && $grid['data'][0][1] === 'Legacy' && $grid['data'][0][3] === '18446744073709551615', 'DataTables filters Legacy and JSON preserves unsigned BIGINT');
    check(request($sessions['cs'], $prefix . 'serah/' . $reportId, ['nominal_setor_aktual' => '100'], false)[0] !== 200, 'report CSRF enforced');
    check(request($sessions['cs'], $prefix . 'terima/' . $reportId, ['unused' => '1'])[0] === 403, 'report H16 denied to CS');
    check(request($sessions['manajemen'], $prefix . 'tahu/' . $reportId, ['unused' => '1'])[0] === 422, 'H17 rejected while open');
    check(request($sessions['manajemen'], $prefix . 'buka/' . $legacyId, ['alasan' => 'uji'])[0] === 422, 'legacy mutation rejected');
    $pdo->exec("INSERT INTO dp_laporan_isi(laporan_id,nota_id,metode_bayar,pemasukan) VALUES($reportId,$reportNota,0,1)");
    $extra = (int) $pdo->lastInsertId();
    check(request($sessions['cs'], $prefix . 'serah/' . $reportId, ['nominal_setor_aktual' => '100', 'revision' => $openRevision])[0] === 422, 'H15 rejects stale page after new receipt');
    $pdo->exec("DELETE FROM dp_laporan_isi WHERE id=$extra");
    $pdo->exec("UPDATE dp_laporan_isi SET nama='Snapshot Dikoreksi' WHERE laporan_id=$reportId AND metode_bayar=0");
    check(request($sessions['cs'], $prefix . 'serah/' . $reportId, ['nominal_setor_aktual' => '100', 'revision' => $openRevision])[0] === 422, 'H15 rejects same-total detail change');
    $mutate = static function (string $group, string $action, array $data = []) use ($prefix, $reportId, $sessions, $readRevision): bool {
        $cookie = $sessions[$group];
        return post($cookie, $prefix . $action . '/' . $reportId, $data + ['revision' => $readRevision($cookie)])['success'];
    };
    check($mutate('cs', 'serah', ['nominal_setor_aktual' => '100']), 'H15 submits actual');
    $oldAcceptance = $readRevision($sessions['admin_keuangan']);
    $firstHeader = $pdo->query("SELECT * FROM dp_laporan WHERE id=$reportId")->fetch(PDO::FETCH_ASSOC);
    check($mutate('manajemen', 'buka', ['alasan' => 'Serah ulang']) && $mutate('cs', 'serah', ['nominal_setor_aktual' => '100']), 'report handed over again');
    $pdo->prepare("UPDATE dp_laporan SET diserahkan_at=?,updated_at=? WHERE id=$reportId")->execute([$firstHeader['diserahkan_at'], $firstHeader['updated_at']]);
    check($pdo->query("SELECT * FROM dp_laporan WHERE id=$reportId")->fetch(PDO::FETCH_ASSOC) === $firstHeader
        && request($sessions['admin_keuangan'], $prefix . 'terima/' . $reportId, ['revision' => $oldAcceptance])[0] === 422, 'H16 rejects previous cycle even with identical header');
    check($mutate('admin_keuangan', 'terima'), 'H16 locks without H17');
    check($mutate('supervisor', 'tahu'), 'H17 records on locked report');
    check($mutate('manajemen', 'buka', ['alasan' => 'Koreksi fixture']), 'H18 reopens locked report');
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