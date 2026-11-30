<?php

$actor = $sessions['supervisor']; // H19 + H20 nyata, tanpa mengubah matrix.
$prefix = 'prd' . bin2hex(random_bytes(4));
$productIds = [];
$finishIds = [];
try {
    foreach (['produk', 'finishing'] as $path) {
        [$status] = request($sessions['user'], '/printing/' . $path . '/dropdown');
        check($status === 403, 'P1-c gate');
        [$status] = request($sessions['developer'], '/printing/' . $path . '/simpan', ['nama' => $prefix]);
        check($status === 403, 'Programmer cannot manage price master');
        [$status] = request($sessions['cs'], '/printing/' . $path . '/simpan', ['nama' => $prefix]);
        check($status === 403, 'H19 alone cannot manage price master');
        [$status] = request($actor, '/printing/' . $path . '/simpan', ['nama' => $prefix], false);
        check($status === 403, 'P1-c CSRF');
    }
    [$status, , $body] = request($sessions['developer'], '/printing/produk');
    check($status === 200 && !str_contains($body, 'name="hpp"'), 'general product HTML has no HPP form');
    $valid = ['nama' => $prefix, 'kategori' => 0, 'bahan_jenis_id' => '', 'material_jenis_id' => '', 'lebar' => '1.25', 'panjang' => '2.00', 'rumus' => 0, 'hpp' => 10000, 'harga' => 28000, 'promo' => '', 'promo_awal' => '', 'promo_akhir' => '', 'status' => 1, 'unggulan' => 0];
    foreach ([['hpp' => -1], ['hpp' => '1.5'], ['harga' => 0], ['harga' => 10000], ['harga' => 4294967296], ['kategori' => 2], ['rumus' => 2], ['lebar' => -1], ['panjang' => 1000], ['nama' => str_repeat('a', 101)], ['bahan_jenis_id' => 4294967295], ['promo' => 2000], ['promo_awal' => '2026-11-01'], ['promo' => 10000, 'promo_awal' => '2026-12-01', 'promo_akhir' => '2026-11-01'], ['promo' => 18000, 'promo_awal' => '2026-11-01', 'promo_akhir' => '2026-12-01'], ['promo' => 1000, 'promo_awal' => '2026-02-30', 'promo_akhir' => '2026-12-01']] as $invalid) {
        check(post($actor, '/printing/produk/simpan', array_replace($valid, $invalid))['success'] === false, 'invalid product/price/promo rejected');
    }
    $json = post($actor, '/printing/produk/simpan', $valid);
    check(post($actor, '/printing/produk/simpan', array_replace($valid, ['nama' => $prefix . 'precision', 'lebar' => '0.001']))['success'] === false, 'dimension precision not silently truncated');
    check($json['success'] === true, 'Cetak product create');
    $product = $productIds[] = $json['data']['id'];
    check(post($actor, '/printing/produk/simpan', $valid)['success'] === false, 'product unique');
    foreach ([$sessions['developer'], $actor, $sessions['cs']] as $reader) {
        $json = post($reader, '/printing/produk/get-id', ['id' => $product]);
        check(!array_key_exists('hpp', $json['data']), 'general getId excludes HPP including H19');
        $json = post($reader, '/printing/produk/tabel', ['search' => ['value' => $prefix], 'length' => 10]);
        check(count($json['data']) === 1 && !str_contains(json_encode($json), 'hpp'), 'general DataTables excludes HPP');
        [$status, , $body] = request($reader, '/printing/produk/dropdown');
        check($status === 200 && !str_contains($body, 'hpp'), 'general dropdown excludes HPP');
    }
    [$status] = request($sessions['developer'], '/printing/produk/hpp', ['id' => $product]);
    check($status === 403, 'HPP denied without H19');
    check((int) post($sessions['cs'], '/printing/produk/hpp', ['id' => $product])['data']['hpp'] === 10000, 'H19 explicit endpoint');
    $promo = array_replace($valid, ['id' => $product, 'promo' => 1000, 'promo_awal' => '2026-11-01', 'promo_akhir' => '2026-12-01']);
    check(post($actor, '/printing/produk/simpan', $promo)['success'] === true, 'valid product promo nominal');
    $service = post($actor, '/printing/produk/simpan', array_replace($valid, ['nama' => $prefix . 'Jasa', 'kategori' => 1, 'rumus' => 1, 'lebar' => 0, 'panjang' => 0]));
    check($service['success'] === true, 'Jasa Qty no stock/machine prerequisite');
    $productIds[] = $service['data']['id'];
    $finishing = post($actor, '/printing/finishing/simpan', ['nama' => $prefix, 'status' => 1]);
    check($finishing['success'] === true, 'finishing create');
    $finish = $finishIds[] = $finishing['data']['id'];
    check(post($actor, '/printing/finishing/simpan', ['nama' => $prefix, 'status' => 1])['success'] === false, 'finishing unique');
    check(post($actor, '/printing/finishing/simpan', ['nama' => $prefix . 'bad', 'status' => 2])['success'] === false, 'finishing status validation');
    $pdo->prepare('INSERT INTO konsumen_tipe(nama) VALUES(?)')->execute([$prefix]);
    $type = (int) $pdo->lastInsertId();
    $pdo->prepare('INSERT INTO konsumen(nama,konsumen_tipe_id) VALUES(?,?)')->execute([$prefix, $type]);
    $consumer = (int) $pdo->lastInsertId();
    $pdo->prepare('INSERT INTO dp_nota(no_nota,konsumen_id,tgl_nota) VALUES(?,?,CURRENT_DATE)')->execute(['p' . bin2hex(random_bytes(3)), $consumer]);
    $nota = (int) $pdo->lastInsertId();
    try {
        $pdo->prepare('INSERT INTO dp_nota_isi(nota_id,urutan_item,kode,produk_id,finishing_id,tema,kategori_snapshot,rumus_snapshot,hpp_satuan,harga) VALUES(?,1,?,?,?, ?,0,0,10000,28000)')->execute([$nota, 'x' . bin2hex(random_bytes(3)), $product, $finish, 'Fixture snapshot']);
        check(post($actor, '/printing/produk/hapus', ['id' => $product])['success'] === false, 'referenced product delete restricted');
        check(post($actor, '/printing/finishing/hapus', ['id' => $finish])['success'] === false, 'referenced finishing delete restricted');
        check(post($actor, '/printing/produk/simpan', array_replace($valid, ['id' => $product, 'harga' => 30000, 'hpp' => 11000, 'status' => 0]))['success'] === true, 'referenced product edit/deactivate');
        $snap = $pdo->query("SELECT harga,hpp_satuan FROM dp_nota_isi WHERE nota_id=$nota")->fetch(PDO::FETCH_ASSOC);
        check((int) $snap['harga'] === 28000 && (int) $snap['hpp_satuan'] === 10000, 'transaction snapshots unchanged');
        check(post($actor, '/printing/finishing/simpan', ['id' => $finish, 'nama' => $prefix, 'status' => 0])['success'] === true, 'referenced finishing deactivate');
        foreach (['produk' => $product, 'finishing' => $finish] as $path => $id) {
            [$status, , $body] = request($actor, '/printing/' . $path . '/dropdown');
            check($status === 200 && !in_array($id, array_column(json_decode($body, true), 'id')), 'inactive absent new selection ' . $path);
            check(post($actor, '/printing/' . $path . '/get-id', ['id' => $id])['success'] === true, 'inactive remains readable ' . $path);
        }
    } finally {
        $pdo->prepare('DELETE FROM dp_nota_isi WHERE nota_id=?')->execute([$nota]);
        $pdo->prepare('DELETE FROM dp_nota WHERE id=?')->execute([$nota]);
        $pdo->prepare('DELETE FROM konsumen WHERE id=?')->execute([$consumer]);
        $pdo->prepare('DELETE FROM konsumen_tipe WHERE id=?')->execute([$type]);
    }
    check(post($actor, '/printing/produk/hapus', ['id' => $product])['success'] === true, 'unused product delete');
    check(post($actor, '/printing/finishing/hapus', ['id' => $finish])['success'] === true, 'unused finishing delete');
    echo "SUCCESS P1-c product/finishing/HPP/snapshot checks\n";
} finally {
    foreach ($productIds as $id) $pdo->prepare('DELETE FROM dp_produk WHERE id=?')->execute([$id]);
    foreach ($finishIds as $id) $pdo->prepare('DELETE FROM dp_finishing WHERE id=?')->execute([$id]);
}