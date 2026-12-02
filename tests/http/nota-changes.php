<?php

$tag9g = 'g' . bin2hex(random_bytes(4));
$day9g = '1005-01-01';
$pdo->prepare('INSERT INTO konsumen_tipe(nama) VALUES(?)')->execute([$tag9g]); $type9g = (int) $pdo->lastInsertId();
$pdo->prepare('INSERT INTO konsumen(konsumen_tipe_id,nama) VALUES(?,?)')->execute([$type9g, $tag9g]); $consumer9g = (int) $pdo->lastInsertId();
$pdo->prepare('INSERT INTO dp_produk(nama,kategori,rumus,harga,hpp,status) VALUES(?,1,1,40000,12000,0)')->execute([$tag9g]); $product9g = (int) $pdo->lastInsertId();
$pdo->prepare('INSERT INTO dp_nota(no_nota,konsumen_id,tgl_nota,subtotal,total,status_barang) VALUES(?,?,?,30000,30000,1)')->execute([$tag9g,$consumer9g,$day9g]); $nota9g = (int) $pdo->lastInsertId();
$pdo->prepare('INSERT INTO dp_nota_isi(nota_id,urutan_item,kode,produk_id,tema,kategori_snapshot,rumus_snapshot,hpp_satuan,hpp_total,harga,jumlah,jumlah_bersih,status_cetak,status_barang) VALUES(?,1,?,?,?,1,1,10000,10000,30000,30000,30000,4,1)')->execute([$nota9g,$tag9g.'.01',$product9g,'Jasa historis']); $item9g = (int) $pdo->lastInsertId();
try {
    $url9g = '/printing/nota/ubah/' . $nota9g;
    $cookie9g = $sessions['cs'];
    check(request($sessions['desainer'], $url9g)[0] === 403, '9G edit denied without H04');
    check(request($cookie9g, $url9g, ['payload' => '{}'], false)[0] === 403, '9G edit enforces CSRF');
    $cookie9g = login($accounts['cs'][1]);
    [$code,, $html] = request($cookie9g, $url9g);
    check($code === 200 && preg_match('/name="revision" value="([a-f0-9]{64})"/', $html, $match9g), '9G edit form emits revision');
    $change9g = ['payload' => json_encode(['revision' => $match9g[1], 'items' => [['id' => (string) $item9g, 'qty' => '2', 'tema' => 'Jasa diperbarui']]])];
    [$status9g,, $response9g] = request($cookie9g, $url9g, $change9g);
    check($status9g === 422 && str_contains($response9g, 'preview ulang'), '9G edit requires preview: ' . $status9g . ' ' . substr($response9g, 0, 350));
    $preview9g = post($cookie9g, $url9g . '/preview', $change9g);
    check($preview9g['success'] && $preview9g['data']['header']['total'] === 60000 && !str_contains(json_encode($preview9g), 'hpp'), '9G uses inactive product historical price without disclosing HPP in preview');
    check(post($cookie9g, $url9g, $change9g)['success'], '9G edit committed');
    check(request($cookie9g, $url9g, $change9g)[0] === 422, '9G stale repeat rejected');
    $saved9g = $pdo->query("SELECT hpp_satuan,hpp_total,qty,kode FROM dp_nota_isi WHERE id=$item9g")->fetch(PDO::FETCH_ASSOC);
    check((int) $saved9g['hpp_satuan'] === 10000 && (int) $saved9g['hpp_total'] === 20000 && $saved9g['qty'] === '2.00' && $saved9g['kode'] === $tag9g.'.01', '9G exact historical HPP recalculated, item identity retained');
    $pdo->exec("UPDATE dp_nota_isi SET hpp_satuan=NULL,hpp_total=NULL WHERE id=$item9g");
    [,,$html] = request($cookie9g, $url9g);
    preg_match('/name="revision" value="([a-f0-9]{64})"/', $html, $match9g);
    $blocked9g = ['payload' => json_encode(['revision' => $match9g[1], 'items' => [['id' => $item9g, 'qty' => '3']]])];
    check(request($cookie9g, $url9g . '/preview', $blocked9g)[0] === 422, '9G unknown historical HPP blocks change in item basis');
    if (getenv('PORTAL_BROWSER_MODULE') && getenv('PORTAL_BROWSER_EXECUTABLE')) {
        $env9g = array_merge($environment, ['PORTAL_BROWSER_EMAIL' => $accounts['cs'][1], 'PORTAL_BROWSER_PASSWORD' => $password, 'PORTAL_9G_NOTA' => (string) $nota9g]);
        $process9g = proc_open(['node', "$root/tests/http/nota-changes-browser.cjs"], [STDIN, STDOUT, STDERR], $pipes9g, $root, $env9g);
        check(is_resource($process9g) && proc_close($process9g) === 0, 'Edge edit preview/save followed by cancellation');
    } else {
        $cancel9g = '/printing/nota/batal/' . $nota9g;
        [$code,, $html] = request($cookie9g, $cancel9g);
        check($code === 200 && preg_match('/name="revision" value="([a-f0-9]{64})"/', $html, $match9g), '9G cancel emits revision');
        check(post($cookie9g, $cancel9g, ['revision' => $match9g[1], 'alasan' => 'Kesalahan input'])['success'], '9G cancel atomically committed');
    }
    $cancelled9g = $pdo->query("SELECT no_nota,tgl_nota,konsumen_id,status_nota FROM dp_nota WHERE id=$nota9g")->fetch(PDO::FETCH_ASSOC);
    check($cancelled9g['no_nota'] === $tag9g && $cancelled9g['tgl_nota'] === $day9g && (int) $cancelled9g['konsumen_id'] === $consumer9g
        && (int) $cancelled9g['status_nota'] === 3 && !(int) $pdo->query("SELECT COUNT(*) FROM dp_nota_isi WHERE nota_id=$nota9g")->fetchColumn(), '9G cancellation preserves header identity and removes only items');
    $pdo->prepare('INSERT INTO dp_nota(no_nota,konsumen_id,tgl_nota,total,status_nota) VALUES(?,?,?,?,2)')->execute([$tag9g . 'r',$consumer9g,$day9g,500]);
    $deferred9g = (int) $pdo->lastInsertId();
    $pdo->exec("INSERT INTO dp_laporan(tanggal,shift) VALUES('$day9g',1)"); $report9g = (int) $pdo->lastInsertId();
    $pdo->exec("INSERT INTO dp_nota_bayar(nota_id,urutan,tgl_bayar,shift,metode_bayar,uang_terima,uang_bayar) VALUES($deferred9g,1,'$day9g',1,0,750,750)");
    $payment9g = (int) $pdo->lastInsertId();
    $pdo->exec("INSERT INTO dp_laporan_isi(laporan_id,nota_id,nota_bayar_id,metode_bayar,pemasukan) VALUES($report9g,$deferred9g,$payment9g,0,750)");
    $pdo->prepare('INSERT INTO dp_nota_refund_dasar(nota_id,total_sebelum,total_sesudah,bayar_saat_edit,nominal,user_id,created_at) VALUES(?,1000,500,750,250,?,?)')
        ->execute([$deferred9g,$accounts['cs'][0],'2006-01-01 12:00:00']);
    $basis9g = (int) $pdo->lastInsertId();
    $refundUrl9g = '/printing/pembayaran/refund/' . $deferred9g;
    check(request($sessions['manajemen'], '/printing/nota/ubah/' . $deferred9g)[0] === 403, '9G H11 management does not gain H04');
    check(request($sessions['desainer'], $refundUrl9g)[0] === 403, '9G refund denied without module and H10/H11');
    [$code,, $html] = request($sessions['manajemen'], $refundUrl9g);
    check($code === 200 && preg_match('/name="revision" value="([a-f0-9]{64})"/', $html, $match9g), '9G management H11 form on a paid note');
    $h11 = ['dasar_id' => $basis9g, 'revision' => $match9g[1], 'aktual' => '1', 'nominal' => '100', 'metode' => '1', 'laporan_id' => '0'];
    check(request($cookie9g, $refundUrl9g, $h11)[0] === 422, '9G H10 user cannot post H11');
    if (getenv('PORTAL_BROWSER_MODULE') && getenv('PORTAL_BROWSER_EXECUTABLE')) {
        $refundEnv = array_merge($environment, ['PORTAL_BROWSER_EMAIL' => $accounts['manajemen'][1], 'PORTAL_BROWSER_PASSWORD' => $password,
            'PORTAL_9G_NOTA' => (string) $deferred9g, 'PORTAL_9G_NUMBER' => $tag9g . 'r']);
        $browser = proc_open(['node', "$root/tests/http/nota-changes-browser.cjs", 'refund'], [STDIN, STDOUT, STDERR], $pipes9g, $root, $refundEnv);
        check(is_resource($browser) && proc_close($browser) === 0, 'Edge standalone H11 by management without H04');
    } else check(post($sessions['manajemen'], $refundUrl9g, $h11)['success'], '9G management H11 saves without H04');
    check(request($sessions['manajemen'], $refundUrl9g, $h11)[0] === 422, '9G stale standalone refund rejected');
    $actual9g = $pdo->query("SELECT dasar_id,laporan_id,nominal FROM dp_nota_refund WHERE nota_id=$deferred9g")->fetchAll(PDO::FETCH_ASSOC);
    check(count($actual9g) === 1 && (int) $actual9g[0]['dasar_id'] === $basis9g && $actual9g[0]['laporan_id'] === null && (int) $actual9g[0]['nominal'] === 100, '9G only one standalone actual refund persisted');
} finally {
    if (isset($deferred9g)) {
        foreach (['dp_nota_refund','dp_nota_refund_dasar','dp_laporan_isi','dp_nota_bayar'] as $table) $pdo->exec("DELETE FROM $table WHERE nota_id=$deferred9g");
        $pdo->exec("DELETE FROM dp_nota WHERE id=$deferred9g");
    }
    if (isset($report9g)) $pdo->exec("DELETE FROM dp_laporan WHERE id=$report9g");
    $pdo->exec("DELETE FROM dp_nota_isi WHERE nota_id=$nota9g");
    $pdo->exec("DELETE FROM dp_nota WHERE id=$nota9g");
    $pdo->exec("DELETE FROM dp_produk WHERE id=$product9g");
    $pdo->exec("DELETE FROM konsumen WHERE id=$consumer9g");
    $pdo->exec("DELETE FROM konsumen_tipe WHERE id=$type9g");
}