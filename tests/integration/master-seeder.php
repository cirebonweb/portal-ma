<?php

// Standalone MySQL test: tidak mengganti tests SQLite atau menarget database default.
$_SERVER['CI_ENVIRONMENT'] = 'testing';
ob_start();
require dirname(__DIR__, 2) . '/vendor/codeigniter4/framework/system/Test/bootstrap.php';
set_exception_handler(static function (Throwable $error): void {
    fwrite(STDERR, (string) $error . PHP_EOL);
    exit(1);
});
$config = config('Database');
$connection = array_replace($config->default, [
    'hostname' => getenv('PORTAL_TEST_DB_HOST') ?: '127.0.0.1', 'username' => getenv('PORTAL_TEST_DB_USER') ?: 'root',
    'password' => getenv('PORTAL_TEST_DB_PASSWORD') ?: '', 'database' => 'portal_ma_test', 'DBDriver' => 'MySQLi', 'DBPrefix' => '',
]);
$db = \Config\Database::connect($connection, false);
if ($db->query('SELECT DATABASE() AS nama')->getRow()->nama !== 'portal_ma_test') throw new RuntimeException('Unsafe test target');
$db->transBegin();
try {
    $seeder = new \App\Database\Seeds\PrintingMasterDevelopmentSeeder($config, $db);
    $seeder->run();
    $tables = ['konsumen_tipe', 'konsumen', 'mesin_tipe', 'dp_bahan_jenis', 'dp_bahan_jenis_mesin_tipe', 'dp_produk', 'dp_finishing', 'dp_harga_tipe', 'dp_harga_khusus'];
    $before = [];
    foreach ($tables as $table) $before[$table] = $db->table($table)->countAllResults();
    $seeder->run();
    foreach ($tables as $table) {
        if ($before[$table] !== $db->table($table)->countAllResults()) throw new RuntimeException('Seeder not idempotent: ' . $table);
    }
    $product = $db->table('dp_produk')->where('nama', 'DEV Flexy 340')->get()->getRow()->id;
    $consumer = $db->table('konsumen')->where('nama', 'DEV Sampel Corporate')->get()->getRow();
    $resolver = new \App\Libraries\PrintingPriceResolver($db);
    $assert = static function ($actual, $expected, $label) {
        if ($actual !== $expected) throw new RuntimeException($label . ': ' . json_encode($actual));
        echo 'PASS integration ' . $label . "\n";
    };
    // Isolasi angka dari fixture existing: transaksi luar tetap di-rollback.
    $db->table('dp_produk')->where('id', $product)->update(['harga' => 28000, 'hpp' => 12000, 'promo' => 1000, 'promo_awal' => '2026-11-01', 'promo_akhir' => '2026-12-31', 'status' => 1]);
    $db->table('dp_harga_tipe')->where('produk_id', $product)->where('konsumen_tipe_id', $consumer->konsumen_tipe_id)->update(['harga' => 26000]);
    $db->table('dp_harga_khusus')->where('produk_id', $product)->where('konsumen_id', $consumer->id)->update(['harga' => 25000]);
    $result = $resolver->resolve($product, $consumer->id, '2026-11-30');
    $assert([$result['harga'], $result['sumber']], [25000, 'khusus'], 'special minimum, no second promo subtraction');
    $assert(array_key_exists('hpp', $result), false, 'no HPP output');
    try { $resolver->resolve(4294967295, $consumer->id, '2026-11-30'); throw new RuntimeException('Unknown product accepted'); }
    catch (DomainException $error) { echo "PASS resolver unknown product\n"; }
    try { $resolver->resolve($product, 4294967295, '2026-11-30'); throw new RuntimeException('Unknown consumer accepted'); }
    catch (DomainException $error) { echo "PASS resolver unknown consumer\n"; }
    $db->table('dp_harga_khusus')->where('produk_id', $product)->where('konsumen_id', $consumer->id)->update(['harga' => 27500]);
    $result = $resolver->resolve($product, $consumer->id, '2026-11-30');
    $assert([$result['harga'], $result['sumber']], [26000, 'tipe'], 'type lower than special');
    $db->table('dp_harga_tipe')->where('produk_id', $product)->where('konsumen_tipe_id', $consumer->konsumen_tipe_id)->update(['harga' => 27900]);
    foreach (['2026-11-01', '2026-12-31'] as $date) {
        $result = $resolver->resolve($product, $consumer->id, $date);
        $assert([$result['harga'], $result['sumber']], [27000, 'promo'], 'promo inclusive ' . $date);
    }
    $result = $resolver->resolve($product, $consumer->id, '2027-01-01');
    $assert([$result['harga'], $result['sumber']], [27500, 'khusus'], 'expired promo ignored');
    $db->table('dp_harga_tipe')->where('produk_id', $product)->delete();
    $db->table('dp_harga_khusus')->where('produk_id', $product)->delete();
    $result = $resolver->resolve($product, $consumer->id, '2026-10-31');
    $assert([$result['harga'], $result['sumber']], [28000, 'default'], 'default before promo');
    $db->table('dp_harga_tipe')->insert(['produk_id' => $product, 'konsumen_tipe_id' => $consumer->konsumen_tipe_id, 'harga' => 28000]);
    $result = $resolver->resolve($product, $consumer->id, '2027-01-01');
    $assert([$result['harga'], $result['sumber']], [28000, 'default'], 'tie deterministic default');
    $db->table('dp_harga_tipe')->where('produk_id', $product)->delete();
    foreach (['2026-02-30', 'invalid'] as $date) {
        try { $resolver->resolve($product, $consumer->id, $date); throw new RuntimeException('Invalid date accepted'); }
        catch (InvalidArgumentException $error) { echo "PASS resolver invalid date\n"; }
    }
    $db->table('dp_produk')->where('id', $product)->update(['status' => 0]);
    try { $resolver->resolve($product, $consumer->id, '2026-11-30'); throw new RuntimeException('Inactive product accepted'); }
    catch (DomainException $error) { echo "PASS resolver inactive product\n"; }
    $db->table('dp_produk')->where('id', $product)->update(['status' => 1]);
    $db->table('konsumen')->where('id', $consumer->id)->update(['divisi' => 2]);
    try { $resolver->resolve($product, $consumer->id, '2026-11-30'); throw new RuntimeException('Cross-division consumer accepted'); }
    catch (DomainException $error) { echo "PASS resolver scope\n"; }
    // Akhiri test seed/resolver, lalu uji controller dalam transaksi top-level sendiri.
    $db->transRollback();
    $db->resetTransStatus();
    $db->table('dp_bahan_jenis')->insert(['kategori' => 0, 'kode' => 'fault' . bin2hex(random_bytes(4)), 'nama' => 'Fault fixture', 'gsm' => 340, 'rumus' => 0]);
    $bahanId = $db->insertID();
    $db->table('mesin_tipe')->insert(['nama' => 'fault' . bin2hex(random_bytes(4))]);
    $machineId = $db->insertID();
    $db->table('dp_bahan_jenis_mesin_tipe')->insert(['bahan_jenis_id' => $bahanId, 'mesin_tipe_id' => $machineId]);
    $beforeParent = $db->table('dp_bahan_jenis')->where('id', $bahanId)->get()->getRowArray();
    $beforePivot = $db->table('dp_bahan_jenis_mesin_tipe')->where('bahan_jenis_id', $bahanId)->orderBy('mesin_tipe_id')->get()->getResultArray();
    // Jalur controller yang sama dengan HTTP, dengan fault injection model APP dalam test saja.
    // FK mesin tidak valid sengaja terjadi setelah parent disimpan; buktikan parent dan pivot rollback.
    $testRequest = new \CodeIgniter\HTTP\IncomingRequest(config('App'), new \CodeIgniter\HTTP\URI('http://localhost/'), null, new \CodeIgniter\HTTP\UserAgent());
    $testRequest->setHeader('X-Requested-With', 'XMLHttpRequest');
    $testRequest->setGlobal('post', ['id' => (string) $bahanId, 'kategori' => '0', 'kode' => $beforeParent['kode'], 'nama' => 'rollback sentinel', 'gsm' => '340', 'rumus' => '0', 'mesin_tipe_id' => [(string) $machineId]]);
    $faultModel = new class($db) extends \App\Models\BahanJenisModel {
        public function syncMachines(int $id, array $ids): void { parent::syncMachines($id, [4294967295]); }
    };
    $controller = new class extends \App\Controllers\Printing\BahanJenis {
        public function useTestContext($db, $model, $request): void {
            $this->db = $db; $this->model = $model; $this->request = $request;
            $this->response = service('response');
        }
    };
    $controller->useTestContext($db, $faultModel, $testRequest);
    $response = json_decode($controller->simpan()->getBody(), true);
    $assert($response['success'], false, 'controller pivot failure rejected');
    $assert($db->table('dp_bahan_jenis')->where('id', $bahanId)->get()->getRowArray(), $beforeParent, 'controller parent rollback');
    $assert($db->table('dp_bahan_jenis_mesin_tipe')->where('bahan_jenis_id', $bahanId)->orderBy('mesin_tipe_id')->get()->getResultArray(), $beforePivot, 'controller pivot rollback');
    echo "SUCCESS seeder idempotent and resolver on portal_ma_test; rollback fixtures\n";
} finally {
    $db->transRollback();
    if (isset($bahanId)) $db->table('dp_bahan_jenis')->where('id', $bahanId)->delete();
    if (isset($machineId)) $db->table('mesin_tipe')->where('id', $machineId)->delete();
    $db->close();
    ob_end_flush();
}