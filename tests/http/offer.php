<?php

$offerTag = 'web9h' . bin2hex(random_bytes(4));
$pdo->prepare('INSERT INTO konsumen_tipe(nama) VALUES(?)')->execute([$offerTag]); $offerType = (int) $pdo->lastInsertId();
$pdo->prepare('INSERT INTO konsumen(konsumen_tipe_id,nama,divisi) VALUES(?,?,1)')->execute([$offerType, $offerTag]); $offerConsumer = (int) $pdo->lastInsertId();
$pdo->prepare('INSERT INTO dp_produk(nama,kategori,rumus,lebar,panjang,harga,hpp,status) VALUES(?,0,0,0,0,35000,10000,1)')->execute([$offerTag]); $offerProduct = (int) $pdo->lastInsertId();
$offerAdmin = $sessions['admin_keuangan']; $offerSupervisor = $sessions['supervisor'];
$offerBase = '/printing/penawaran';
$offerRevision = static function (string $cookie, string $path): string {
    [$code, , $body] = request($cookie, $path);
    check($code === 200 && preg_match('/name="revision" value="([a-f0-9]{64})"/', $body, $m), 'Penawaran detail dengan fingerprint');
    return $m[1];
};
try {
    check(request($sessions['cs'], $offerBase)[0] === 403, 'Penawaran modul menolak CS');
    check(request($offerSupervisor, $offerBase . '/baru')[0] === 403, 'Penawaran H01 tidak diwarisi H07');
    foreach (['produk', 'finishing', 'konsumen'] as $kind) check(request($offerAdmin, '/printing/' . $kind . '/dropdown')[0] === 200, "Penawaran dropdown $kind");
    [$code, , $body] = request($offerAdmin, $offerBase . '/baru');
    check($code === 200 && preg_match('/id="submitToken" value="([^"]+)"/', $body, $m), 'Penawaran form H01');
    $today = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d');
    $input = ['tgl_nota' => $today, 'berlaku_sampai' => $today, 'konsumen_id' => $offerConsumer, 'diskon_mode' => 'persen', 'diskon' => '100',
        'items' => [['produk_id' => $offerProduct, 'tema' => "$offerTag tema", 'qty' => '1', 'lebar' => '1', 'panjang' => '1']]];
    $form = ['submit_token' => $m[1], 'payload' => json_encode($input)];
    check(!post($offerAdmin, $offerBase . '/baru/simpan', $form)['success'], 'Penawaran wajib preview');
    check(post($offerAdmin, $offerBase . '/baru/kalkulasi', $form)['data']['needs_approval'], 'Penawaran preview 100%');
    $saved = post($offerAdmin, $offerBase . '/baru/simpan', $form);
    check($saved['success'], 'Penawaran simpan belum divalidasi');
    $id = (int) $saved['data']['id']; $path = "$offerBase/detail/$id";
    $revision = $offerRevision($offerAdmin, $path);
    [$code, , $body] = request($offerAdmin, $offerBase . '?q=' . urlencode("$offerTag tema"));
    check($code === 200 && str_contains($body, "detail/$id"), 'Penawaran pencarian tema');
    check(request($offerAdmin, "$path/validasi-diskon", ['revision' => $revision, 'konfirmasi_h07' => '1'])[0] === 403, 'Penawaran H02 tidak memberi H07');
    check(request($offerSupervisor, "$path/validasi-diskon", ['revision' => $revision, 'konfirmasi_h07' => '1'], false)[0] === 403, 'Penawaran H07 memerlukan CSRF');
    request($offerAdmin, "$path/setujui", ['revision' => $revision, 'konfirmasi_h07' => '1']);
    check((int) $pdo->query("SELECT status FROM dp_penawaran WHERE id=$id")->fetchColumn() === 0, 'Penawaran H02 tidak bisa memalsukan H07');
    request($offerSupervisor, "$path/validasi-diskon", ['revision' => $revision, 'konfirmasi_h07' => '1']);
    request($offerAdmin, "$path/setujui", ['revision' => $revision]);
    check((int) $pdo->query("SELECT status FROM dp_penawaran WHERE id=$id")->fetchColumn() === 0, 'Penawaran fingerprint lama ditolak');
    request($offerAdmin, "$path/setujui", ['revision' => $offerRevision($offerAdmin, $path)]);
    request($offerAdmin, "$path/konversi", ['revision' => $offerRevision($offerAdmin, $path)]);
    $row = $pdo->query("SELECT n.diskon_validasi_user_id,n.user_buat,n.total,p.status FROM dp_nota n JOIN dp_penawaran p ON p.id=n.penawaran_id WHERE p.id=$id")->fetch(PDO::FETCH_ASSOC);
    check($row && (int) $row['diskon_validasi_user_id'] === $accounts['supervisor'][0] && (int) $row['user_buat'] === $accounts['admin_keuangan'][0]
        && (int) $row['status'] === 4 && (int) $row['total'] === 0, 'Penawaran HTTP konversi H02 dengan validator H07 terpisah');

    if (getenv('PORTAL_BROWSER_MODULE') && getenv('PORTAL_BROWSER_EXECUTABLE')) {
        $browserEnv = array_merge($environment, ['PORTAL_BROWSER_EMAIL' => $accounts['admin_keuangan'][1], 'PORTAL_OFFER_H07_EMAIL' => $accounts['supervisor'][1],
            'PORTAL_BROWSER_PASSWORD' => $password, 'PORTAL_OFFER_FIXTURE' => $offerTag]);
        $process = proc_open(['node', "$root/tests/http/offer-browser.cjs"], [STDIN, STDOUT, STDERR], $offerPipes, $root, $browserEnv);
        check(is_resource($process) && proc_close($process) === 0, 'Penawaran Edge revisi nominal, H07, H02 dan konversi');
    }
} finally {
    $pdo->exec("DELETE i FROM dp_nota_isi i JOIN dp_nota n ON n.id=i.nota_id WHERE n.konsumen_id=$offerConsumer");
    $pdo->exec("DELETE FROM dp_nota WHERE konsumen_id=$offerConsumer");
    foreach ($pdo->query("SELECT id FROM dp_penawaran WHERE konsumen_id=$offerConsumer ORDER BY id DESC")->fetchAll(PDO::FETCH_COLUMN) as $offerId) {
        $pdo->exec("DELETE FROM dp_penawaran_isi WHERE penawaran_id=" . (int) $offerId);
        $pdo->exec("DELETE FROM dp_penawaran WHERE id=" . (int) $offerId);
    }
    $pdo->exec("DELETE FROM dp_produk WHERE id=$offerProduct");
    $pdo->exec("DELETE FROM konsumen WHERE id=$offerConsumer");
    $pdo->exec("DELETE FROM konsumen_tipe WHERE id=$offerType");
}