<?php

// Dipanggil security.php: koneksi/akun/server fixture yang sama, seluruh data dibersihkan.
$actor = $sessions['developer'];
$prefix = 'fixture' . bin2hex(random_bytes(4));
$consumerIds = [];
$typeIds = [];
try {
    foreach ([$anon, $sessions['user'], $sessions['superadmin']] as $denied) {
        [$status] = request($denied, '/printing/konsumen');
        check(in_array($status, [302, 401, 403], true), 'master requires authenticated allowlisted ID');
    }
    [$status, $headers] = request($actor, '/printing/konsumen');
    check($status === 200 && str_contains($headers, 'no-store'), 'master page private');
    [$status] = request($actor, '/printing/konsumen-tipe/simpan', ['nama' => $prefix], false);
    check($status === 403, 'master CSRF required');
    [$status] = request($actor, '/printing/konsumen-tipe/simpan');
    check($status === 404, 'master mutations POST only');
    foreach (['', str_repeat('a', 31), ['invalid']] as $invalid) {
        check(post($actor, '/printing/konsumen-tipe/simpan', ['nama' => $invalid])['success'] === false, 'type invalid rejected');
    }
    $json = post($actor, '/printing/konsumen-tipe/simpan', ['nama' => $prefix]);
    check($json['success'] === true, 'type create');
    $type = $typeIds[] = $json['data']['id'];
    check(post($actor, '/printing/konsumen-tipe/get-id', ['id' => $type])['data']['nama'] === $prefix, 'type get-id CORE Model magic contract');
    check(post($actor, '/printing/konsumen-tipe/simpan', ['nama' => $prefix])['success'] === false, 'type unique');
    check(post($actor, '/printing/konsumen-tipe/simpan', ['id' => $type, 'nama' => $prefix . 'x'])['success'] === true, 'type update');
    $valid = ['nama' => $prefix, 'konsumen_tipe_id' => $type, 'divisi' => 1, 'email' => 'fixture@example.test', 'whatsapp' => '+62 800000000'];
    foreach ([['konsumen_tipe_id' => ''], ['konsumen_tipe_id' => 4294967295], ['nama' => ''], ['nama' => str_repeat('a', 101)], ['email' => 'invalid'], ['divisi' => 2], ['divisi' => -1], ['whatsapp' => '<script>']] as $invalid) {
        check(post($actor, '/printing/konsumen/simpan', array_replace($valid, $invalid))['success'] === false, 'consumer invalid rejected');
    }
    $json = post($actor, '/printing/konsumen/simpan', $valid + ['user_id' => $accounts['superadmin'][0], 'hpp' => 100]);
    check($json['success'] === true, 'consumer create');
    $consumer = $consumerIds[] = $json['data']['id'];
    check($pdo->query("SELECT user_id FROM konsumen WHERE id=$consumer")->fetchColumn() === null, 'mass assignment user_id blocked');
    check(post($actor, '/printing/konsumen/simpan', $valid)['success'] === false, 'consumer unique');
    $updated = array_replace($valid, ['id' => $consumer, 'nama' => $prefix . '<b>literal</b>', 'divisi' => 0]);
    check(post($actor, '/printing/konsumen/simpan', $updated)['success'] === true, 'consumer update common scope');
    check(post($actor, '/printing/konsumen/get-id', ['id' => $consumer])['data']['nama'] === $updated['nama'], 'consumer get-id');
    $table = post($actor, '/printing/konsumen/tabel', ['draw' => 5, 'start' => 0, 'length' => 10, 'search' => ['value' => $prefix], 'filter_tipe' => $type]);
    check($table['draw'] === 5 && count($table['data']) === 1 && str_contains($table['data'][0][2], '&lt;b&gt;'), 'DataTables search/filter escaped HTML');
    check(post($actor, '/printing/konsumen-tipe/hapus', ['id' => $type])['success'] === false, 'type FK restrict');
    $pdo->prepare('INSERT INTO konsumen(konsumen_tipe_id,nama,divisi) VALUES(?,?,2)')->execute([$type, $prefix . 'Ad']);
    $advertising = $consumerIds[] = (int) $pdo->lastInsertId();
    foreach (['get-id', 'simpan', 'hapus'] as $action) {
        [$status] = request($actor, '/printing/konsumen/' . $action, ['id' => $advertising] + $valid);
        check($status === 404, 'cross-division direct ID blocked ' . $action);
    }
    [$status, , $body] = request($actor, '/printing/konsumen/dropdown?q=' . $prefix);
    $dropdown = json_decode($body, true);
    check($status === 200 && count($dropdown) === 1 && (int) $dropdown[0]['id'] === $consumer, 'dropdown scope and search');
    $pdo->prepare('INSERT INTO dp_nota(no_nota,konsumen_id,tgl_nota) VALUES(?,?,CURRENT_DATE)')->execute(['t' . bin2hex(random_bytes(3)), $consumer]);
    $nota = (int) $pdo->lastInsertId();
    try {
        check(post($actor, '/printing/konsumen/hapus', ['id' => $consumer])['success'] === false, 'transaction consumer protected');
    } finally {
        $pdo->prepare('DELETE FROM dp_nota WHERE id=?')->execute([$nota]);
    }
    check(post($actor, '/printing/konsumen/hapus', ['id' => $consumer])['success'] === true, 'unused consumer delete');
    $pdo->prepare('DELETE FROM konsumen WHERE id=?')->execute([$advertising]);
    check(post($actor, '/printing/konsumen-tipe/hapus', ['id' => $type])['success'] === true, 'unused type delete');
    echo "SUCCESS P1-a HTTP CRUD/scope/FK/CSRF\n";
} finally {
    foreach ($consumerIds as $id) $pdo->prepare('DELETE FROM konsumen WHERE id=?')->execute([$id]);
    foreach ($typeIds as $id) $pdo->prepare('DELETE FROM konsumen_tipe WHERE id=?')->execute([$id]);
}