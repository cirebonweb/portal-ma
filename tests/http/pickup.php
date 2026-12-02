<?php

$number9h = 'h' . bin2hex(random_bytes(3));
$pdo->prepare('INSERT INTO konsumen_tipe(nama) VALUES(?)')->execute([$number9h]); $type9h = (int) $pdo->lastInsertId();
$pdo->prepare('INSERT INTO konsumen(konsumen_tipe_id,nama) VALUES(?,?)')->execute([$type9h, $number9h]); $consumer9h = (int) $pdo->lastInsertId();
$pdo->prepare('INSERT INTO dp_produk(nama,kategori,rumus) VALUES(?,0,1)')->execute([$number9h]); $product9h = (int) $pdo->lastInsertId();
$pdo->prepare("INSERT INTO dp_nota(no_nota,konsumen_id,tgl_nota,total) VALUES(?,?,'1005-01-01',500)")->execute([$number9h, $consumer9h]); $nota9h = (int) $pdo->lastInsertId();
$pdo->prepare('INSERT INTO dp_nota_isi(nota_id,urutan_item,kode,produk_id,tema,kategori_snapshot,rumus_snapshot,qty) VALUES(?,1,?,?,?,0,1,2)')->execute([$nota9h, $number9h.'.01', $product9h, 'Tema '.$number9h]); $item9h = (int) $pdo->lastInsertId();
try {
    $url9h = '/printing/pengambilan/nota/' . $nota9h;
    $prod9h = $url9h . '/produksi/' . $item9h;
    check(request($sessions['admin_keuangan'], $url9h)[0] === 403, '9H independent module access');
    check(request($sessions['operator'], $url9h)[0] === 200, '9H operator can read pickup');
    check(request($sessions['operator'], $prod9h, ['status' => '3'])[0] === 403, '9H operator lacks H12');
    check(request($sessions['cs'], $prod9h, ['status' => '3'], false)[0] === 403, '9H H12 enforces CSRF');
    if (getenv('PORTAL_BROWSER_MODULE') && getenv('PORTAL_BROWSER_EXECUTABLE')) {
        $env9h = array_merge($environment, ['PORTAL_BROWSER_EMAIL' => $accounts['cs'][1], 'PORTAL_BROWSER_PASSWORD' => $password, 'PORTAL_9H_NUMBER' => $number9h]);
        $process9h = proc_open(['node', "$root/tests/http/pickup-browser.cjs"], [STDIN, STDOUT, STDERR], $pipes9h, $root, $env9h);
        check(is_resource($process9h) && proc_close($process9h) === 0, '9H Edge production, queue, manual pickup and history');
    } else {
        foreach (['3', '4'] as $status9h) check(in_array(request($sessions['cs'], $prod9h, ['status' => $status9h])[0], [302, 303], true), '9H manual production redirect');
        [$code9h,, $body9h] = request($sessions['operator'], $url9h);
        check($code9h === 200 && preg_match('/name="revision" value="([a-f0-9]{64})"/', $body9h, $match9h), '9H operator pickup form');
        check(in_array(request($sessions['operator'], $url9h, ['revision' => $match9h[1], 'semua' => '1', 'nama_pengambil' => 'Pengambil', 'tgl_pengambilan' => '2026-12-02'])[0], [302, 303], true), '9H manual pickup redirect');
    }
    $actual9h = $pdo->query("SELECT n.status_nota,n.status_barang,i.qty_diambil FROM dp_nota n JOIN dp_nota_isi i ON i.nota_id=n.id WHERE n.id=$nota9h")->fetch(PDO::FETCH_ASSOC);
    check((int) $actual9h['status_nota'] === 0 && (int) $actual9h['status_barang'] === 1 && $actual9h['qty_diambil'] === '2.00', '9H UI fully picked up an unpaid note');
} finally {
    $pdo->exec("DELETE FROM dp_pengambilan WHERE nota_id=$nota9h");
    $pdo->exec("DELETE FROM dp_nota_isi WHERE nota_id=$nota9h");
    $pdo->exec("DELETE FROM dp_nota WHERE id=$nota9h");
    $pdo->exec("DELETE FROM dp_produk WHERE id=$product9h");
    $pdo->exec("DELETE FROM konsumen WHERE id=$consumer9h");
    $pdo->exec("DELETE FROM konsumen_tipe WHERE id=$type9h");
}