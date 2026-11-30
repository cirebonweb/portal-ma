<?php

$actor = $sessions['supervisor'];
$prefix = 'prc' . bin2hex(random_bytes(4));
$type = $consumer = $advertising = $product = null;
try {
    $pdo->prepare('INSERT INTO konsumen_tipe(nama) VALUES(?)')->execute([$prefix]);
    $type = (int) $pdo->lastInsertId();
    $pdo->prepare('INSERT INTO konsumen(nama,konsumen_tipe_id,divisi) VALUES(?,?,1)')->execute([$prefix, $type]);
    $consumer = (int) $pdo->lastInsertId();
    $pdo->prepare('INSERT INTO konsumen(nama,konsumen_tipe_id,divisi) VALUES(?,?,2)')->execute([$prefix . 'Ad', $type]);
    $advertising = (int) $pdo->lastInsertId();
    $pdo->prepare('INSERT INTO dp_produk(nama,hpp,harga) VALUES(?,10000,28000)')->execute([$prefix]);
    $product = (int) $pdo->lastInsertId();
    foreach (['harga-tipe' => ['konsumen_tipe_id', $type], 'harga-khusus' => ['konsumen_id', $consumer]] as $path => [$owner, $ownerId]) {
        foreach ([$sessions['developer'], $sessions['cs'], $sessions['superadmin']] as $denied) {
            foreach (['tabel', 'get-id', 'simpan', 'hapus'] as $action) {
                [$status] = request($denied, '/printing/' . $path . '/' . $action, ['id' => 1]);
                check($status === 403, 'P1-d H20 required ' . $action);
            }
        }
        [$status] = request($actor, '/printing/' . $path . '/simpan', ['harga' => 20000], false);
        check($status === 403, 'P1-d CSRF');
        $valid = [$owner => $ownerId, 'produk_id' => $product, 'harga' => 23000];
        foreach ([[$owner => ''], [$owner => 4294967295], ['produk_id' => 4294967295], ['harga' => 0], ['harga' => -1], ['harga' => '12000.5'], ['harga' => 10000], ['harga' => 9999], ['harga' => 4294967296]] as $invalid) {
            check(post($actor, '/printing/' . $path . '/simpan', array_replace($valid, $invalid))['success'] === false, 'invalid tariff rejected');
        }
        if ($owner === 'konsumen_id') check(post($actor, '/printing/' . $path . '/simpan', array_replace($valid, [$owner => $advertising]))['success'] === false, 'cross-division price owner rejected');
        $json = post($actor, '/printing/' . $path . '/simpan', $valid + ['hpp' => 1, 'status' => 1]);
        check($json['success'] === true, 'tariff create');
        $id = $json['data']['id'];
        check(post($actor, '/printing/' . $path . '/simpan', $valid)['success'] === false, 'tariff pair unique');
        check(post($actor, '/printing/' . $path . '/get-id', ['id' => $id])['data'][$owner] == $ownerId, 'tariff get-id');
        check(post($actor, '/printing/' . $path . '/simpan', $valid + ['id' => $id])['success'] === true, 'tariff self-update pair accepted');
        $table = post($actor, '/printing/' . $path . '/tabel', ['filter_pemilik' => $ownerId, 'filter_produk' => $product, 'search' => ['value' => $prefix], 'length' => 10]);
        check(count($table['data']) === 1 && !str_contains(json_encode($table), 'hpp'), 'tariff DataTables/filter no HPP');
        $payload = ['id' => $product, 'nama' => $prefix, 'kategori' => 0, 'bahan_jenis_id' => '', 'material_jenis_id' => '', 'lebar' => 0, 'panjang' => 0, 'rumus' => 0, 'hpp' => 23000, 'harga' => 28000, 'promo' => '', 'promo_awal' => '', 'promo_akhir' => '', 'unggulan' => 0, 'status' => 1];
        check(post($actor, '/printing/produk/simpan', $payload)['success'] === false, 'HPP update conflicting tariff rejected');
        $pdo->prepare('UPDATE dp_produk SET status=0 WHERE id=?')->execute([$product]);
        check(post($actor, '/printing/' . $path . '/simpan', $valid + ['id' => $id])['success'] === false, 'inactive product cannot receive tariff');
        check(post($actor, '/printing/' . $path . '/get-id', ['id' => $id])['success'] === true, 'inactive tariff history remains readable');
        $pdo->prepare('UPDATE dp_produk SET status=1 WHERE id=?')->execute([$product]);
        check(post($actor, '/printing/' . $path . '/hapus', ['id' => $id])['success'] === true, 'tariff delete');
    }
    $pdo->prepare('INSERT INTO dp_harga_khusus(konsumen_id,produk_id,harga) VALUES(?,?,23000)')->execute([$advertising, $product]);
    $outOfScope = (int) $pdo->lastInsertId();
    foreach (['get-id', 'simpan', 'hapus'] as $action) {
        [$status] = request($actor, '/printing/harga-khusus/' . $action, ['id' => $outOfScope, 'konsumen_id' => $consumer, 'produk_id' => $product, 'harga' => 23000]);
        check($status === 404, 'cross-division tariff direct ID denied ' . $action);
    }
    $table = post($actor, '/printing/harga-khusus/tabel', ['filter_produk' => $product, 'length' => 10]);
    check($table['recordsTotal'] === 0, 'Advertising tariff absent from list');
    // Database unique/FK tested independently of endpoint validation.
    $pdo->prepare('INSERT INTO dp_harga_tipe(konsumen_tipe_id,produk_id,harga) VALUES(?,?,24000)')->execute([$type, $product]);
    try {
        $pdo->prepare('INSERT INTO dp_harga_tipe(konsumen_tipe_id,produk_id,harga) VALUES(?,?,25000)')->execute([$type, $product]);
        throw new RuntimeException('Expected unique constraint');
    } catch (PDOException $error) { check($error->errorInfo[1] === 1062, 'tariff DB pair unique'); }
    try {
        $pdo->prepare('INSERT INTO dp_harga_tipe(konsumen_tipe_id,produk_id,harga) VALUES(4294967295,?,25000)')->execute([$product]);
        throw new RuntimeException('Expected FK constraint');
    } catch (PDOException $error) { check($error->errorInfo[1] === 1452, 'tariff DB FK'); }
    $pdo->prepare('DELETE FROM dp_produk WHERE id=?')->execute([$product]);
    check((int) $pdo->query("SELECT COUNT(*) FROM dp_harga_tipe WHERE produk_id=$product")->fetchColumn() === 0 && (int) $pdo->query("SELECT COUNT(*) FROM dp_harga_khusus WHERE produk_id=$product")->fetchColumn() === 0, 'derived prices cascade without transaction history');
    echo "SUCCESS P1-d price CRUD/H20/scope/unique/FK/HPP checks\n";
} finally {
    if ($product) $pdo->prepare('DELETE FROM dp_produk WHERE id=?')->execute([$product]);
    foreach ([$consumer, $advertising] as $id) if ($id) $pdo->prepare('DELETE FROM konsumen WHERE id=?')->execute([$id]);
    if ($type) $pdo->prepare('DELETE FROM konsumen_tipe WHERE id=?')->execute([$type]);
}