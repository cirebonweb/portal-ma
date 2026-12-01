<?php

$_SERVER['CI_ENVIRONMENT'] = 'testing';
ob_start();
require dirname(__DIR__, 2) . '/vendor/codeigniter4/framework/system/Test/bootstrap.php';
set_exception_handler(static function (Throwable $e): void { fwrite(STDERR, (string) $e); exit(1); });
$config = config('Database');
$connection = array_replace($config->default, ['hostname' => getenv('PORTAL_TEST_DB_HOST') ?: '127.0.0.1', 'username' => getenv('PORTAL_TEST_DB_USER') ?: 'root', 'password' => getenv('PORTAL_TEST_DB_PASSWORD') ?: '', 'database' => 'portal_ma_test', 'DBDriver' => 'MySQLi', 'DBPrefix' => '', 'strictOn' => true]);
$db = \Config\Database::connect($connection, false);
if ($db->query('SELECT DATABASE() AS n')->getRow()->n !== 'portal_ma_test') throw new RuntimeException('Unsafe target');
$settingsConfig = new \CodeIgniter\Settings\Config\Settings(); $settingsConfig->handlers = [];
\Config\Services::injectMock('settings', new \CodeIgniter\Settings\Settings($settingsConfig));
$count = 0;
class NotaCommitFailureConnection extends \CodeIgniter\Database\MySQLi\Connection
{
    public function transCommit(): bool { return false; }
}
class NotaCommitFailureResult extends \CodeIgniter\Database\MySQLi\Result {}
class NotaCommitFailureBuilder extends \CodeIgniter\Database\MySQLi\Builder {}
$assert = static function (bool $ok, string $label) use (&$count): void { if (!$ok) throw new RuntimeException('FAIL ' . $label); ++$count; echo "PASS $label\n"; };
$worker = $argv[1] ?? null;
if ($worker === 'worker') {
    $actor = new \CodeIgniter\Shield\Entities\User(['id' => (int) $argv[2]]); $actor->setGroupsCache(['supervisor']); $actor->setPermissionsCache([]);
    $payload = json_decode(file_get_contents($argv[3]), true, 32, JSON_THROW_ON_ERROR);
    $service = new class($db) extends \App\Libraries\PrintingNotaService {
        protected function allocateNumber(): string { $number = parent::allocateNumber(); usleep(300000); return $number; }
    };
    $result = $service->create($payload, $actor, $service::fingerprint($service->calculate($payload, $actor)));
    file_put_contents($argv[4], json_encode($result));
    exit(0);
}
$ids = []; $processes = []; $files = []; $seeded = [];
$tables = ['konsumen_tipe', 'konsumen', 'mesin_tipe', 'dp_bahan_jenis', 'dp_produk', 'dp_finishing', 'dp_harga_tipe', 'dp_harga_khusus'];
foreach ($tables as $table) $seeded[$table] = array_column($db->table($table)->select('id')->get()->getResultArray(), 'id');
$name = 'nota9d' . bin2hex(random_bytes(5));
$db->table('users')->insert(['username' => $name, 'active' => 1]); $actorId = (int) $db->insertID();
$actor = new \CodeIgniter\Shield\Entities\User(['id' => $actorId]); $actor->setGroupsCache(['supervisor']); $actor->setPermissionsCache([]);
try {
    (new \App\Database\Seeds\PrintingMasterDevelopmentSeeder($config, $db))->run();
    $consumer = (int) $db->table('konsumen')->where('nama', 'DEV Sampel Corporate')->get()->getRow()->id;
    $product = (int) $db->table('dp_produk')->where('nama', 'DEV Flexy Dinamis')->get()->getRow()->id;
    $payload = ['konsumen_id' => $consumer, 'tgl_nota' => '2026-11-30', 'diskon_mode' => 'persen', 'diskon' => '0', 'items' => [
        ['produk_id' => $product, 'tema' => $name, 'qty' => '1', 'lebar' => '1.01', 'panjang' => '1.01'],
        ['produk_id' => $product, 'tema' => $name . ' second', 'qty' => '1', 'lebar' => '0.50', 'panjang' => '0.50', 'harga_min' => '1'],
    ]];
    $service = new \App\Libraries\PrintingNotaService($db);
    $r = $service->calculate($payload, $actor);
    $assert($r['total'] === 57000 && $r['items'][0]['hpp_total'] === 12242, 'seeded master exact physical calculation');
    config('Printing')->diskonMaksPersen = '10';
    $normal = $payload; $normal['diskon'] = '10';
    $assert(!$service->calculate($normal, $actor)['needs_approval'], 'normal Settings boundary 10 percent');
    $normal['diskon'] = '10.01';
    $assert($service->calculate($normal, $actor)['needs_approval'], 'special Settings above 10 percent');
    $normal['diskon_mode'] = 'nominal'; $normal['diskon'] = '5700';
    $assert(!$service->calculate($normal, $actor)['needs_approval'], 'normal nominal exact Settings ratio');
    $normal['diskon'] = '5701';
    $assert($service->calculate($normal, $actor)['needs_approval'], 'nominal ratio not rounded below Settings limit');
    $beforeCount = $db->table('dp_nota')->countAllResults();
    $beforeAllocator = $db->table('dp_nomor_urut')->where('kode', 'nota')->get()->getRowArray();
    $fault = new class($db) extends \App\Libraries\PrintingNotaService {
        private int $written = 0;
        protected function insertItem(array $item): void { if (++$this->written === 2) $item['produk_id'] = 4294967295; parent::insertItem($item); }
    };
    $fingerprint = $service::fingerprint($r);
    try { $fault->create($payload, $actor, $fingerprint); throw new LogicException('Fault accepted'); }
    catch (\CodeIgniter\Database\Exceptions\DatabaseException|RuntimeException $e) { $assert(true, 'injected second item FK failed'); }
    $db->resetTransStatus();
    $assert($beforeCount === $db->table('dp_nota')->countAllResults(), 'failed save header rolled back');
    $assert($db->table('dp_nota_isi')->where('tema', $name)->countAllResults() === 0, 'failed save first item rolled back');
    $assert($beforeAllocator === $db->table('dp_nomor_urut')->where('kode', 'nota')->get()->getRowArray(), 'failed save allocator rolled back');
    // Simulasi driver menolak commit: hasil sukses tidak boleh dikembalikan dan allocator rollback.
    $failedCommitDb = new NotaCommitFailureConnection($connection);
    try { (new \App\Libraries\PrintingNotaService($failedCommitDb))->create($payload, $actor, $fingerprint); throw new LogicException('Commit failure accepted'); }
    catch (RuntimeException $e) { $assert(str_contains($e->getMessage(), 'Commit'), 'driver commit failure rejected'); }
    $failedCommitDb->close();
    $assert($beforeCount === $db->table('dp_nota')->countAllResults() && $beforeAllocator === $db->table('dp_nomor_urut')->where('kode', 'nota')->get()->getRowArray(), 'commit failure rolled back header and allocator');
    // Dua proses, dua koneksi independen, tidak memegang outer transaction test.
    $input = tempnam(sys_get_temp_dir(), 'nota-input-'); $files[] = $input; file_put_contents($input, json_encode($payload));
    $outputs = [];
    for ($i = 0; $i < 2; ++$i) {
        $workerPayload = $payload;
        // Produk dan konsumen berbeda: kedua koneksi baru bersaing pada allocator, bukan terserialisasi lock master.
        if ($i === 1) {
            $workerPayload['konsumen_id'] = (int) $db->table('konsumen')->where('nama', 'DEV Sampel Retail')->get()->getRow()->id;
            $workerPayload['items'] = [['produk_id' => (int) $db->table('dp_produk')->where('nama', 'DEV Jasa Desain')->get()->getRow()->id, 'tema' => $name . ' parallel jasa', 'qty' => '1', 'lebar' => '0', 'panjang' => '0']];
        }
        $workerInput = tempnam(sys_get_temp_dir(), 'nota-input-'); $files[] = $workerInput; file_put_contents($workerInput, json_encode($workerPayload));
        $output = tempnam(sys_get_temp_dir(), 'nota-output-'); $files[] = $output; $outputs[] = $output;
        $log = tempnam(sys_get_temp_dir(), 'nota-log-'); $files[] = $log;
        $processes[] = proc_open([PHP_BINARY, __FILE__, 'worker', (string) $actorId, $workerInput, $output], [0 => ['pipe', 'r'], 1 => ['file', $log, 'a'], 2 => ['file', $log, 'a']], $pipes, ROOTPATH);
    }
    foreach ($processes as $process) $assert(is_resource($process) && proc_close($process) === 0, 'concurrent independent connection committed');
    $processes = [];
    foreach ($outputs as $output) { $row = json_decode(file_get_contents($output), true, 32, JSON_THROW_ON_ERROR); $ids[] = $row['id']; $numbers[] = (int) $row['no_nota']; }
    sort($numbers);
    $assert($numbers[1] === $numbers[0] + 1, 'allocator unique contiguous concurrent numbers');
    $assert((int) $db->table('dp_nomor_urut')->where('kode', 'nota')->get()->getRow()->nomor_terakhir === $numbers[1], 'allocator matches issued number');
    foreach ($ids as $index => $id) {
        $assert($db->table('dp_nota_isi')->where('nota_id', $id)->countAllResults() === ($index === 0 ? 2 : 1), 'concurrent header has all items');
        $assert((int) $db->table('dp_nota')->where('id', $id)->get()->getRow()->sisa === ($index === 0 ? 57000 : 35000), 'trigger authoritative balance');
    }
    // Legacy: pecahan dan HPP NULL dibaca tanpa mengubah atau merekalkulasi snapshot.
    $legacyId = $ids[0];
    $db->table('dp_nota')->where('id', $legacyId)->update(['is_legacy' => 1]);
    $db->table('dp_nota_isi')->where('nota_id', $legacyId)->update(['qty' => '1.25', 'hpp_satuan' => null, 'hpp_total' => null, 'keterangan_legacy' => 'Fixture historis']);
    $detail = (new \App\Models\NotaModel($db))->detail($legacyId, true);
    $assert($detail['items'][0]['qty'] === '1.25' && $detail['items'][0]['hpp_total'] === null, 'legacy fractional quantity and unknown HPP preserved');
    $hidden = (new \App\Models\NotaModel($db))->detail($legacyId, false);
    $assert(!array_key_exists('hpp_total', $hidden['items'][0]), 'detail query excludes HPP without H19');
    echo "SUCCESS: $count nota MariaDB assertions\n";
} finally {
    foreach ($processes as $process) if (is_resource($process)) { proc_terminate($process); proc_close($process); }
    $created = $db->table('dp_nota')->where('user_buat', $actorId)->get()->getResultArray();
    foreach ($created as $header) { $db->table('dp_nota_isi')->where('nota_id', $header['id'])->delete(); $db->table('dp_nota')->where('id', $header['id'])->delete(); }
    foreach (array_reverse($tables) as $table) {
        $query = $db->table($table); if ($seeded[$table]) $query->whereNotIn('id', $seeded[$table]); else $query->where('id >', 0);
        $query->delete();
    }
    $db->table('users')->where('id', $actorId)->delete();
    foreach ($files as $file) if (is_file($file)) unlink($file);
    $db->close(); ob_end_flush();
}