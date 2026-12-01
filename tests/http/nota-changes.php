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
} finally {
    $pdo->exec("DELETE FROM dp_nota_isi WHERE nota_id=$nota9g");
    $pdo->exec("DELETE FROM dp_nota WHERE id=$nota9g");
    $pdo->exec("DELETE FROM dp_produk WHERE id=$product9g");
    $pdo->exec("DELETE FROM konsumen WHERE id=$consumer9g");
    $pdo->exec("DELETE FROM konsumen_tipe WHERE id=$type9g");
}