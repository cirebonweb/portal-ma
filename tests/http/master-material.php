<?php

$actor = $sessions['developer'];
$prefix = 'mat' . bin2hex(random_bytes(4));
$machineIds = [];
$materialIds = [];
try {
    foreach (['bahan-jenis', 'mesin-tipe'] as $path) {
        [$status] = request($sessions['user'], '/printing/' . $path . '/dropdown');
        check($status === 403, 'P1-b gate ' . $path);
        [$status] = request($actor, '/printing/' . $path . '/simpan', ['nama' => $prefix], false);
        check($status === 403, 'P1-b CSRF ' . $path);
    }
    [$status] = request($actor, '/printing/bahan-jenis');
    check($status === 200, 'P1-b page');
    foreach (['A', 'B'] as $suffix) {
        $json = post($actor, '/printing/mesin-tipe/simpan', ['nama' => $prefix . $suffix]);
        check($json['success'] === true, 'machine type create');
        $machineIds[] = $json['data']['id'];
    }
    check(post($actor, '/printing/mesin-tipe/simpan', ['nama' => $prefix . 'A'])['success'] === false, 'machine type unique');
    check(post($actor, '/printing/mesin-tipe/get-id', ['id' => $machineIds[0]])['data']['nama'] === $prefix . 'A', 'machine type get-id');
    check(post($actor, '/printing/mesin-tipe/simpan', ['id' => $machineIds[1], 'nama' => $prefix . 'C'])['success'] === true, 'machine type update');
    $valid = ['kategori' => 0, 'kode' => $prefix, 'nama' => $prefix, 'gsm' => 340, 'rumus' => 0, 'mesin_tipe_id' => $machineIds];
    foreach ([['mesin_tipe_id' => []], ['mesin_tipe_id' => '1'], ['mesin_tipe_id' => ['1oops']], ['mesin_tipe_id' => [4294967295]], ['kategori' => 1], ['kategori' => 2], ['gsm' => -1], ['gsm' => 65536], ['rumus' => 2], ['kode' => str_repeat('x', 31)]] as $invalid) {
        check(post($actor, '/printing/bahan-jenis/simpan', array_replace($valid, $invalid))['success'] === false, 'invalid material/pivot rejected');
    }
    $json = post($actor, '/printing/bahan-jenis/simpan', $valid);
    check($json['success'] === true, 'material parent and pivot create');
    $material = $materialIds[] = $json['data']['id'];
    check((int) $pdo->query("SELECT COUNT(*) FROM dp_bahan_jenis_mesin_tipe WHERE bahan_jenis_id=$material")->fetchColumn() === 2, 'multi-machine persisted');
    $edit = post($actor, '/printing/bahan-jenis/get-id', ['id' => $material]);
    check(count($edit['data']['mesin_tipe_id']) === 2, 'edit machine selection');
    check(post($actor, '/printing/bahan-jenis/simpan', $valid)['success'] === false, 'material code unique');
    check(post($actor, '/printing/mesin-tipe/hapus', ['id' => $machineIds[0]])['success'] === false, 'machine mapped protected');
    $edit = array_replace($valid, ['id' => $material, 'mesin_tipe_id' => [$machineIds[1], $machineIds[1]]]);
    check(post($actor, '/printing/bahan-jenis/simpan', $edit)['success'] === true, 'machine synchronization deduplicates');
    check((int) $pdo->query("SELECT COUNT(*) FROM dp_bahan_jenis_mesin_tipe WHERE bahan_jenis_id=$material")->fetchColumn() === 1, 'stale pivot removed');
    [$status, , $body] = request($actor, '/printing/bahan-jenis/dropdown?mesin_tipe_id=' . $machineIds[0]);
    check($status === 200 && !in_array($material, array_column(json_decode($body, true), 'id')), 'compatibility dropdown uses pivot');
    $table = post($actor, '/printing/bahan-jenis/tabel', ['filter_mesin' => $machineIds[1], 'filter_kategori' => 0, 'length' => 10]);
    check(in_array($material, array_column($table['data'], 0)), 'material DataTables compatibility filter');
    // FK failure injected at storage boundary, no schema alteration or trigger added.
    $db = new mysqli($host, $username, $passwordDb, 'portal_ma_test');
    $db->begin_transaction();
    try {
        $db->query("UPDATE dp_bahan_jenis SET nama='must rollback' WHERE id=$material");
        $db->query("DELETE FROM dp_bahan_jenis_mesin_tipe WHERE bahan_jenis_id=$material");
        try {
            $db->query("INSERT INTO dp_bahan_jenis_mesin_tipe VALUES($material,4294967295)");
            throw new RuntimeException('Expected FK failure');
        } catch (mysqli_sql_exception $error) {
            check($error->getCode() === 1452, 'invalid pivot FK fails');
        }
    } finally { $db->rollback(); $db->close(); }
    check($pdo->query("SELECT nama FROM dp_bahan_jenis WHERE id=$material")->fetchColumn() === $prefix && (int) $pdo->query("SELECT COUNT(*) FROM dp_bahan_jenis_mesin_tipe WHERE bahan_jenis_id=$material")->fetchColumn() === 1, 'atomic parent/pivot rollback storage');
    $pdo->prepare('INSERT INTO dp_produk(nama,bahan_jenis_id) VALUES(?,?)')->execute([$prefix, $material]);
    $product = (int) $pdo->lastInsertId();
    try {
        check(post($actor, '/printing/bahan-jenis/hapus', ['id' => $material])['success'] === false, 'product material reference protected');
        check(post($actor, '/printing/bahan-jenis/simpan', array_replace($edit, ['kategori' => 1, 'mesin_tipe_id' => []]))['success'] === false, 'referenced category cannot change');
    } finally { $pdo->prepare('DELETE FROM dp_produk WHERE id=?')->execute([$product]); }
    check(post($actor, '/printing/bahan-jenis/simpan', array_replace($edit, ['kategori' => 1, 'mesin_tipe_id' => []]))['success'] === true, 'unused category switch material clears pivot');
    check((int) $pdo->query("SELECT COUNT(*) FROM dp_bahan_jenis_mesin_tipe WHERE bahan_jenis_id=$material")->fetchColumn() === 0, 'material no compatibility rows');
    check(post($actor, '/printing/bahan-jenis/hapus', ['id' => $material])['success'] === true, 'unused material delete');
    foreach ($machineIds as $id) check(post($actor, '/printing/mesin-tipe/hapus', ['id' => $id])['success'] === true, 'unused machine type delete');
    echo "SUCCESS P1-b material/machine/atomic-pivot checks\n";
} finally {
    foreach ($materialIds as $id) $pdo->prepare('DELETE FROM dp_bahan_jenis WHERE id=?')->execute([$id]);
    foreach ($machineIds as $id) $pdo->prepare('DELETE FROM mesin_tipe WHERE id=?')->execute([$id]);
}