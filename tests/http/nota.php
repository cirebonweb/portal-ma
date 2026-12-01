<?php

// Dipanggil harness security.php; seluruh fixture terbatas portal_ma_test.
$cs = $sessions['cs']; $supervisor = $sessions['supervisor'];
$notaIds = []; $notaProducts = [];
$typeName = 'nota9d' . bin2hex(random_bytes(5));
$pdo->prepare('INSERT INTO konsumen_tipe(nama) VALUES(?)')->execute([$typeName]); $notaType = (int) $pdo->lastInsertId();
$pdo->prepare('INSERT INTO konsumen(konsumen_tipe_id,nama,divisi) VALUES(?,?,1)')->execute([$notaType, $typeName]); $notaConsumer = (int) $pdo->lastInsertId();
foreach ([['Cetak', 0, 0, 0, 0, 28000, 12000], ['Jasa', 1, 1, 0, 0, 35000, 10000]] as [$label, $category, $formula, $w, $l, $price, $hpp]) {
    $pdo->prepare('INSERT INTO dp_produk(nama,kategori,rumus,lebar,panjang,harga,hpp,status) VALUES(?,?,?,?,?,?,?,1)')->execute([$typeName . $label, $category, $formula, $w, $l, $price, $hpp]);
    $notaProducts[] = (int) $pdo->lastInsertId();
}
function notaToken(string $cookie): string {
    [$status, , $body] = request($cookie, '/printing/nota/baru');
    check($status === 200, 'nota form authorized');
    preg_match('/id="submitToken" value="([^"]+)"/', $body, $m);
    check(isset($m[1]), 'nota server submit token');
    return $m[1];
}
try {
    foreach ([$anon, $sessions['developer'], $sessions['user'], $sessions['operator']] as $denied) {
        [$status] = request($denied, '/printing/nota');
        check(in_array($status, [302, 401, 403], true), 'nota access denied');
    }
    [$status] = request($cs, '/printing/nota/detail/4294967295'); check($status === 404, 'nota missing 404');
    [$status] = request($cs, '/printing/nota/simpan'); check($status === 404, 'nota GET mutation denied');
    [$status] = request($cs, '/printing/nota/simpan', [], false); check($status === 403, 'nota CSRF required');
    $payload = ['konsumen_id' => $notaConsumer, 'tgl_nota' => '2026-11-30', 'diskon_mode' => 'persen', 'diskon' => '0',
        'items' => [['produk_id' => $notaProducts[0], 'tema' => 'Tema unik ' . $typeName, 'qty' => '2', 'lebar' => '1.01', 'panjang' => '1.01'], ['produk_id' => $notaProducts[1], 'tema' => 'Jasa ' . $typeName, 'qty' => '1', 'lebar' => '0', 'panjang' => '0']]];
    $calc = post($cs, '/printing/nota/kalkulasi', ['payload' => json_encode($payload)]);
    check($calc['success'] && $calc['data']['total'] === 92500, 'nota server physical calculation');
    $tampered = $payload; $tampered['total'] = 1; $tampered['items'][0]['harga'] = 1; $tampered['items'][0]['hpp_satuan'] = 0; $tampered['user_buat'] = $accounts['developer'][0];
    $token = notaToken($cs);
    $normalPost = ['submit_token' => $token, 'payload' => json_encode($tampered)];
    check(!post($cs, '/printing/nota/simpan', $normalPost)['success'], 'nota normal requires preview');
    check(post($cs, '/printing/nota/kalkulasi', $normalPost)['success'], 'nota normal preview bound to token');
    $pdo->exec("UPDATE dp_produk SET hpp=12001 WHERE id={$notaProducts[0]}");
    $stale = post($cs, '/printing/nota/simpan', $normalPost);
    check(!$stale['success'] && str_contains(json_encode($stale), 'preview ulang'), 'nota normal rejects stale HPP');
    $pdo->exec("UPDATE dp_produk SET hpp=12000 WHERE id={$notaProducts[0]}");
    check(post($cs, '/printing/nota/kalkulasi', $normalPost)['success'], 'nota normal renewed preview');
    $tiny = array_replace($payload, ['diskon_mode' => 'nominal', 'diskon' => '1']);
    $tinyPreview = post($cs, '/printing/nota/kalkulasi', ['payload' => json_encode($tiny)]);
    check($tinyPreview['success'] && $tinyPreview['data']['diskon_nominal'] === 1 && $tinyPreview['data']['diskon_persen'] === '0.00', 'nota nominal Rp1 rounds to 0.00 percent');
    $deniedTiny = post($sessions['desainer'], '/printing/nota/kalkulasi', ['payload' => json_encode($tiny)]);
    check(!$deniedTiny['success'] && str_contains(json_encode($deniedTiny), 'H06'), 'nota Rp1 still requires H06');
    $save = post($cs, '/printing/nota/simpan', ['submit_token' => $token, 'payload' => json_encode($tampered)]);
    check($save['success'], 'nota officially created'); $id = $save['data']['id']; $notaIds[] = $id;
    $header = $pdo->query("SELECT * FROM dp_nota WHERE id=$id")->fetch(PDO::FETCH_ASSOC);
    check((int) $header['total'] === 92500 && (int) $header['user_buat'] === $accounts['cs'][0], 'nota ignores forged totals and actor');
    check((int) $header['sisa'] === 92500 && (int) $header['status_nota'] === 0 && (int) $header['bayar'] === 0, 'nota trigger balance initial status');
    check((bool) preg_match('/^[0-9]{5,10}$/', $header['no_nota']), 'nota official number format');
    $items = $pdo->query("SELECT * FROM dp_nota_isi WHERE nota_id=$id ORDER BY urutan_item")->fetchAll(PDO::FETCH_ASSOC);
    check(count($items) === 2 && $items[0]['kode'] === $header['no_nota'] . '.01', 'nota items codes');
    check((int) $items[0]['status_cetak'] === 1 && (int) $items[0]['status_barang'] === 0 && (int) $items[1]['status_barang'] === 1, 'nota mixed item states');
    $again = post($cs, '/printing/nota/simpan', ['submit_token' => $token, 'payload' => json_encode($tampered)]);
    check($again['success'] && $again['data']['id'] === $id, 'nota double submit same ID');
    $tampered['items'][0]['qty'] = '3';
    check(!post($cs, '/printing/nota/simpan', ['submit_token' => $token, 'payload' => json_encode($tampered)])['success'], 'nota token cannot reuse changed payload');
    $table = post($cs, '/printing/nota/tabel', ['draw' => 1, 'start' => 0, 'length' => 10, 'search' => ['value' => $typeName]]);
    check($table['recordsFiltered'] === 1 && count($table['data']) === 1, 'nota search no header fanout');
    $table = post($cs, '/printing/nota/tabel', ['search' => ['value' => 'Tema unik ' . $typeName]]);
    check(count($table['data']) === 1, 'nota theme exists search');
    $table = post($cs, '/printing/nota/tabel', ['filter_nota' => '2', 'search' => ['value' => $typeName]]);
    check(count($table['data']) === 0, 'nota status filter');
    $table = post($cs, '/printing/nota/tabel', ['tanggal_awal' => '2026-12-01', 'search' => ['value' => $typeName]]);
    check(count($table['data']) === 0, 'nota date filter');
    [$status, , $body] = request($cs, '/printing/nota/detail/' . $id);
    check($status === 200 && str_contains($body, 'HPP satuan'), 'nota H19 detail');
    // Aktifkan fixture Desainer untuk membuktikan HPP tidak dikirim; allowlist child server saja.
    [$status, , $body] = request($sessions['desainer'], '/printing/nota/detail/' . $id);
    check($status === 200 && !str_contains($body, 'HPP satuan'), 'nota no H19 no HPP detail');
    $noHpp = post($sessions['desainer'], '/printing/nota/kalkulasi', ['payload' => json_encode($payload)]);
    check($noHpp['success'] && !isset($noHpp['data']['items'][0]['hpp_total']), 'nota preview HPP isolated');
    foreach ([['items' => []], ['konsumen_id' => 4294967295], ['diskon_mode' => []], ['diskon' => []], ['items' => [['produk_id' => $notaProducts[0], 'tema' => '', 'qty' => 1]]]] as $bad) {
        check(!post($cs, '/printing/nota/kalkulasi', ['payload' => json_encode(array_replace($payload, $bad))])['success'], 'nota invalid payload rejected');
    }
    $custom = $payload; $custom['items'][0]['finishing_custom'] = 'Finishing custom aman';
    $custom['items'][0]['target_selesai'] = '2026-12-01';
    check(post($cs, '/printing/nota/kalkulasi', ['payload' => json_encode($custom)])['success'], 'nota custom finishing optional target');
    $custom['items'][0]['finishing_id'] = '4294967295';
    check(!post($cs, '/printing/nota/kalkulasi', ['payload' => json_encode($custom)])['success'], 'nota finishing invalid or double choice rejected');
    $custom['items'][0]['finishing_id'] = ''; $custom['items'][0]['target_selesai'] = '2026-02-30';
    check(!post($cs, '/printing/nota/kalkulasi', ['payload' => json_encode($custom)])['success'], 'nota invalid target date rejected');
    $fixed = $pdo->prepare('UPDATE dp_produk SET lebar=1,panjang=1 WHERE id=?'); $fixed->execute([$notaProducts[0]]);
    check(!post($cs, '/printing/nota/kalkulasi', ['payload' => json_encode($payload)])['success'], 'nota fixed dimension manipulation rejected');
    $pdo->exec("UPDATE dp_produk SET lebar=0,panjang=0 WHERE id={$notaProducts[0]}");
    $free = $payload; $free['diskon'] = '100'; $free['konfirmasi_h07'] = '1'; $free['diskon_validasi_user_id'] = $accounts['supervisor'][0];
    check(!post($cs, '/printing/nota/simpan', ['submit_token' => notaToken($cs), 'payload' => json_encode($free)])['success'], 'nota forged approval denied');
    $missingApproval = $free; $missingApproval['konfirmasi_h07'] = '0';
    $approvalPost = ['submit_token' => notaToken($supervisor), 'payload' => json_encode($missingApproval)];
    check(post($supervisor, '/printing/nota/kalkulasi', $approvalPost)['success'], 'nota H07 preview before confirmation');
    $deniedApproval = post($supervisor, '/printing/nota/simpan', $approvalPost);
    check(!$deniedApproval['success'] && str_contains(json_encode($deniedApproval), 'H07'), 'nota H07 explicit confirmation required');
    $freeToken = notaToken($supervisor);
    check(!post($supervisor, '/printing/nota/simpan', ['submit_token' => $freeToken, 'payload' => json_encode($free)])['success'], 'nota H07 cannot skip server preview');
    check(post($supervisor, '/printing/nota/kalkulasi', ['submit_token' => $freeToken, 'payload' => json_encode($free)])['success'], 'nota approval preview');
    $changedApproval = $free; $changedApproval['items'][0]['tema'] = 'Changed after approval';
    check(!post($supervisor, '/printing/nota/simpan', ['submit_token' => $freeToken, 'payload' => json_encode($changedApproval)])['success'], 'nota H07 preview cannot approve changed payload');
    $pdo->exec("UPDATE dp_produk SET harga=28500 WHERE id={$notaProducts[0]}");
    check(!post($supervisor, '/printing/nota/simpan', ['submit_token' => $freeToken, 'payload' => json_encode($free)])['success'], 'nota H07 preview invalidated by master price change');
    $pdo->exec("UPDATE dp_produk SET harga=28000 WHERE id={$notaProducts[0]}");
    $savedFree = post($supervisor, '/printing/nota/simpan', ['submit_token' => $freeToken, 'payload' => json_encode($free)]);
    check($savedFree['success'], 'nota H07 free created'); $freeId = $savedFree['data']['id']; $notaIds[] = $freeId;
    $freeHeader = $pdo->query("SELECT * FROM dp_nota WHERE id=$freeId")->fetch(PDO::FETCH_ASSOC);
    check((int) $freeHeader['total'] === 0 && (int) $freeHeader['status_nota'] === 2 && (int) $freeHeader['diskon_validasi_user_id'] === $accounts['supervisor'][0], 'nota free paid and real session validator');
    check((int) $pdo->query("SELECT COUNT(*) FROM dp_nota_bayar WHERE nota_id=$freeId")->fetchColumn() === 0, 'nota free no zero payment');
    foreach ([0, 1] as $index) {
        $single = $payload; $single['items'] = [$payload['items'][$index]];
        $singlePost = ['submit_token' => notaToken($cs), 'payload' => json_encode($single)];
        check(post($cs, '/printing/nota/kalkulasi', $singlePost)['success'], 'nota single category preview');
        $savedSingle = post($cs, '/printing/nota/simpan', $singlePost);
        check($savedSingle['success'], 'nota single category created'); $singleId = $savedSingle['data']['id']; $notaIds[] = $singleId;
        check((int) $pdo->query("SELECT status_barang FROM dp_nota WHERE id=$singleId")->fetchColumn() === $index, 'nota Cetak/Jasa header physical status');
    }
    $snapshot = $items;
    $pdo->exec("UPDATE dp_produk SET status=0,harga=99000,hpp=100 WHERE id={$notaProducts[0]}");
    check($snapshot === $pdo->query("SELECT * FROM dp_nota_isi WHERE nota_id=$id ORDER BY urutan_item")->fetchAll(PDO::FETCH_ASSOC), 'nota snapshot unchanged master edit');
    [$status, , $body] = request($cs, '/printing/nota/detail/' . $id);
    check($status === 200 && str_contains($body, 'Tema unik'), 'nota inactive master historical detail');
    check(!post($cs, '/printing/nota/kalkulasi', ['payload' => json_encode($payload)])['success'], 'nota inactive product denied new');
    $pdo->exec("UPDATE dp_produk SET status=1 WHERE id={$notaProducts[0]}");
    $pdo->exec("UPDATE konsumen SET divisi=2 WHERE id=$notaConsumer");
    check(!post($cs, '/printing/nota/kalkulasi', ['payload' => json_encode($payload)])['success'], 'nota advertising consumer denied');
    [$status] = request($cs, '/printing/nota/detail/' . $id); check($status === 200, 'nota history not hidden when consumer scope changes');
    if (getenv('PORTAL_BROWSER_MODULE') && getenv('PORTAL_BROWSER_EXECUTABLE')) {
        $seedTables = ['konsumen_tipe', 'konsumen', 'mesin_tipe', 'dp_bahan_jenis', 'dp_produk', 'dp_finishing', 'dp_harga_tipe', 'dp_harga_khusus'];
        $beforeSeed = [];
        foreach ($seedTables as $table) $beforeSeed[$table] = $pdo->query("SELECT id FROM $table")->fetchAll(PDO::FETCH_COLUMN);
        try {
            $seedProcess = proc_open([PHP_BINARY, "$root/tests/integration/seed-master-test.php"], [STDIN, STDOUT, STDERR], $pipes, $root);
            check(is_resource($seedProcess) && proc_close($seedProcess) === 0, 'browser master development seeder');
            $browserEnvironment = array_merge($environment, ['PORTAL_BROWSER_EMAIL' => $accounts['cs'][1], 'PORTAL_BROWSER_PASSWORD' => $password, 'PORTAL_BROWSER_NEW_NAME' => $typeName]);
            $browser = proc_open(['node', "$root/tests/http/nota-browser.cjs"], [STDIN, STDOUT, STDERR], $pipes, $root, $browserEnvironment);
            check(is_resource($browser) && proc_close($browser) === 0, 'browser official nota from seeded masters without manual SQL');
        } finally {
            $stmt = $pdo->prepare('SELECT DISTINCT n.id FROM dp_nota n JOIN dp_nota_isi i ON i.nota_id=n.id WHERE n.user_buat=? AND i.tema=?');
            $stmt->execute([$accounts['cs'][0], 'UAT 9D browser ' . $typeName]);
            foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $browserId) { $pdo->exec("DELETE FROM dp_nota_isi WHERE nota_id=$browserId"); $pdo->exec("DELETE FROM dp_nota WHERE id=$browserId"); }
            foreach (array_reverse($seedTables) as $table) {
                $where = $beforeSeed[$table] ? ' WHERE id NOT IN (' . implode(',', array_map('intval', $beforeSeed[$table])) . ')' : '';
                $pdo->exec("DELETE FROM $table$where");
            }
        }
    }
} finally {
    foreach ($notaIds as $id) { $pdo->exec("DELETE FROM dp_nota_isi WHERE nota_id=$id"); $pdo->exec("DELETE FROM dp_nota WHERE id=$id"); }
    foreach ($notaProducts as $id) $pdo->exec("DELETE FROM dp_produk WHERE id=$id");
    $pdo->exec("DELETE FROM konsumen WHERE id=$notaConsumer"); $pdo->exec("DELETE FROM konsumen_tipe WHERE id=$notaType");
}