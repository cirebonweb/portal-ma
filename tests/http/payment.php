<?php

$tag = 'pay' . bin2hex(random_bytes(3));
$day = '1003-02-10';
if ($pdo->query("SELECT COUNT(*) FROM dp_laporan WHERE tanggal='$day'")->fetchColumn()) throw new RuntimeException('Fixture date occupied');
$pdo->prepare('INSERT INTO konsumen_tipe(nama) VALUES(?)')->execute([$tag]); $payType = (int) $pdo->lastInsertId();
$pdo->prepare('INSERT INTO konsumen(konsumen_tipe_id,nama) VALUES(?,?)')->execute([$payType,$tag]); $payConsumer = (int) $pdo->lastInsertId();
$pdo->prepare('INSERT INTO dp_nota(konsumen_id,no_nota,tgl_nota,total) VALUES(?,?,?,200000)')->execute([$payConsumer,$tag,$day]); $payNota = (int) $pdo->lastInsertId();
$png = tempnam(sys_get_temp_dir(), 'ma9e-img'); $bad = tempnam(sys_get_temp_dir(), 'ma9e-bad');
imagepng(imagecreatetruecolor(2, 2), $png); file_put_contents($bad, 'not an image');
try {
    [$code,,$html] = request($sessions['cs'], '/printing/nota/detail/' . $payNota);
    check($code === 200 && str_contains($html, 'Terima Pembayaran'), 'payment action on note detail');
    [$code] = request($sessions['manajemen'], '/printing/nota/detail/' . $payNota);
    check(in_array($code,[302,403],true), 'H08 without note module cannot view full note');
    [$code] = request($sessions['manajemen'], '/printing/pembayaran/cari?no_nota=' . $tag);
    check(in_array($code,[302,303],true), 'H08 without H03 can look up note');
    [$code,,$html] = request($sessions['manajemen'], '/printing/pembayaran/nota/' . $payNota);
    check($code === 200 && preg_match('/name="submit_token" value="([a-f0-9]+)"/', $html, $match) === 1, 'standalone H08 form token');
    $data = ['nota_id'=>$payNota,'submit_token'=>$match[1],'tgl_bayar'=>$day,'shift'=>1,'metode_bayar'=>1,'uang_terima'=>50000];
    [$code] = request($sessions['admin_keuangan'], '/printing/pembayaran/nota/' . $payNota);
    check(in_array($code,[302,403],true), 'payment history permission does not grant H08');
    [$code] = request($sessions['manajemen'], '/printing/pembayaran/simpan', $data, false);
    check($code === 403, 'payment CSRF enforced');
    check(!post($sessions['manajemen'], '/printing/pembayaran/simpan', $data)['success'], 'transfer without proof rejected');
    check(!post($sessions['manajemen'], '/printing/pembayaran/simpan', $data + ['bukti_bayar'=>new CURLFile($bad,'image/png','bad.png')])['success'], 'spoofed image rejected');
    $data['bukti_bayar'] = new CURLFile($png,'image/png','synthetic.png');
    $result = post($sessions['manajemen'], '/printing/pembayaran/simpan', $data);
    check($result['success'] && $result['data']['uang_bayar'] === 50000, 'transfer with proof recorded');
    $payId = $result['data']['id'];
    $repeat = post($sessions['manajemen'], '/printing/pembayaran/simpan', $data);
    check($repeat['success'] && $repeat['data']['id'] === $payId, 'payment idempotent replay');
    check(!post($sessions['manajemen'], '/printing/pembayaran/simpan', array_replace($data,['uang_terima'=>50001]))['success'], 'payment mutated replay rejected');
    [$code,$headers,$bytes] = request($sessions['cs'], '/printing/pembayaran/bukti/' . $payId);
    check($code === 200 && str_contains($headers,'no-store') && str_contains(strtolower($headers),'attachment') && str_starts_with($bytes,"\x89PNG"), 'private proof download');
    foreach ([$anon,$sessions['supervisor']] as $denied) {
        [$code] = request($denied, '/printing/pembayaran/bukti/' . $payId);
        check(in_array($code,[302,401,403],true), 'proof denied without module access');
    }
    $table = post($sessions['admin_keuangan'], '/printing/pembayaran/tabel', ['search'=>['value'=>$tag],'shift'=>1,'metode_bayar'=>1,'status_bayar'=>1,'awal'=>$day,'akhir'=>$day]);
    check($table['recordsFiltered'] === 1 && str_contains(json_encode($table['data']), 'Belum Lunas'), 'history search, date, shift, method and status filters');
    if (getenv('PORTAL_BROWSER_MODULE') && getenv('PORTAL_BROWSER_EXECUTABLE')) {
        $env = array_merge($environment, ['PORTAL_BROWSER_EMAIL'=>$accounts['cs'][1], 'PORTAL_BROWSER_PASSWORD'=>$password, 'PORTAL_PAYMENT_NOTA'=>(string) $payNota, 'PORTAL_PAYMENT_NO'=>$tag, 'PORTAL_PAYMENT_DATE'=>$day,'PORTAL_PAYMENT_IMAGE'=>$png]);
        $process = proc_open(['node', "$root/tests/http/payment-browser.cjs"], [STDIN, STDOUT, STDERR], $pipes, $root, $env);
        check(is_resource($process) && proc_close($process) === 0, 'browser payment proof, settlement, detail history and search');
        check((int) $pdo->query("SELECT sisa FROM dp_nota WHERE id=$payNota")->fetchColumn() === 0, 'browser settlement reached database');
    }
} finally {
    $keys = $pdo->query("SELECT bukti_bayar FROM dp_nota_bayar WHERE nota_id=$payNota AND bukti_bayar IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN);
    $pdo->exec("DELETE FROM dp_laporan_isi WHERE nota_id=$payNota");
    $pdo->exec("DELETE FROM dp_nota_bayar WHERE nota_id=$payNota");
    $pdo->exec("DELETE FROM dp_nota WHERE id=$payNota");
    $pdo->exec("DELETE FROM dp_laporan WHERE tanggal='$day'");
    $pdo->exec("DELETE FROM konsumen WHERE id=$payConsumer");
    $pdo->exec("DELETE FROM konsumen_tipe WHERE id=$payType");
    foreach ($keys as $key) if (preg_match('/\A[a-f0-9]{64}\.png\z/', $key)) unlink($root . '/writable/printing-payment-proof/' . $key);
    unlink($png); unlink($bad);
}