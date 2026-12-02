<?php

use App\Libraries\PrintingPickupService;
use CodeIgniter\Shield\Entities\User;

$_SERVER['CI_ENVIRONMENT'] = 'testing';
ob_start();
require dirname(__DIR__, 2) . '/vendor/codeigniter4/framework/system/Test/bootstrap.php';
require dirname(__DIR__) . '/_support/PrintingMigrationTarget.php';
class PickupFailureConnection extends \CodeIgniter\Database\MySQLi\Connection
{
    public function transCommit(): bool { return false; }
}
class PickupFailureResult extends \CodeIgniter\Database\MySQLi\Result {}
class PickupFailureBuilder extends \CodeIgniter\Database\MySQLi\Builder {}
set_exception_handler(static function (Throwable $e): void { fwrite(STDERR, (string) $e); exit(1); });
$db = PrintingMigrationTarget::connect('portal_ma_test');
$settings = new \CodeIgniter\Settings\Config\Settings();
$settings->handlers = [];
\Config\Services::injectMock('settings', new \CodeIgniter\Settings\Settings($settings));
$service = new PrintingPickupService($db);
if (($argv[1] ?? null) === 'worker') {
    $job = json_decode($argv[2], true, flags: JSON_THROW_ON_ERROR);
    $worker = new User(); $worker->id = $job['actor']; $worker->setGroupsCache(['supervisor']); $worker->setPermissionsCache([]);
    try {
        if (isset($job['cancel'])) $service->correct($job['nota'], $job['cancel'], $job['input'] + ['alasan' => 'Salah input'], $worker, true);
        else $service->record($job['nota'], $job['input'], $worker, true);
        echo 'saved';
    } catch (DomainException $e) { echo $e->getMessage(); }
    exit;
}
$assert = static function (bool $success, string $name): void {
    if (!$success) throw new RuntimeException($name);
    echo "PASS $name\n";
};
$reject = static function (callable $fn, string $message) use ($assert): void {
    try { $fn(); } catch (DomainException $e) { $assert(str_contains($e->getMessage(), $message), $message); return; }
    throw new RuntimeException('Expected refusal: ' . $message);
};
$tag = 'h' . bin2hex(random_bytes(5));
$fixtures = [];
$insert = static function (string $table, array $data) use ($db, &$fixtures): int {
    if (!$db->table($table)->insert($data)) throw new RuntimeException('Fixture insert failed: ' . $table);
    $id = (int) $db->insertID(); $fixtures[] = [$table, $id]; return $id;
};
try {
    $actorId = $insert('users', ['username' => $tag, 'active' => 1]);
    $actor = new User(); $actor->id = $actorId; $actor->setGroupsCache(['supervisor']); $actor->setPermissionsCache([]);
    $operator = new User(); $operator->id = $actorId; $operator->setGroupsCache(['operator']); $operator->setPermissionsCache([]);
    $type = $insert('konsumen_tipe', ['nama' => $tag]);
    $consumer = $insert('konsumen', ['nama' => $tag, 'konsumen_tipe_id' => $type]);
    $product = $insert('dp_produk', ['nama' => $tag, 'kategori' => 0, 'rumus' => 1]);
    $id = $insert('dp_nota', ['no_nota' => substr($tag, 0, 8), 'konsumen_id' => $consumer, 'tgl_nota' => '1005-01-01', 'total' => 500, 'is_legacy' => 1]);
    $item = $insert('dp_nota_isi', ['nota_id' => $id, 'urutan_item' => 1, 'kode' => $tag . '.01', 'produk_id' => $product, 'tema' => $tag, 'qty' => '2.25', 'kategori_snapshot' => 0, 'rumus_snapshot' => 1]);
    $jasa = $insert('dp_nota_isi', ['nota_id' => $id, 'urutan_item' => 2, 'kode' => $tag . '.02', 'produk_id' => $product, 'tema' => $tag, 'qty' => 1, 'kategori_snapshot' => 1, 'rumus_snapshot' => 1, 'status_cetak' => 4, 'status_barang' => 1]);
    $input = ['nama_pengambil' => 'Pengambil', 'tgl_pengambilan' => '2026-12-02', 'qty' => [$item => '1.10']];
    $save = static fn (array $data = []) => $service->manual($id, $data + ['revision' => $service->state($id)['revision']] + $input, $actor);
    $reject($save, 'Item belum siap');
    $reject(fn () => $service->production($id, $item, '3', $operator), 'Aksi tidak diizinkan');
    $reject(fn () => $service->production($id, $item, '4', $actor), 'Transisi produksi');
    $reject(fn () => $service->production($id, $jasa, '3', $actor), 'Transisi produksi');
    $cetak = $insert('dp_cetak', ['kode' => $tag]);
    $db->table('dp_cetak_isi')->insert(['cetak_id' => $cetak, 'nota_isi_id' => $item]);
    try { $reject(fn () => $service->production($id, $item, '3', $actor), 'Transisi produksi'); }
    finally { $db->table('dp_cetak_isi')->where('cetak_id', $cetak)->delete(); }
    $service->production($id, $item, '3', $actor);
    $service->production($id, $item, '4', $actor);
    $reject(fn () => $save(['qty' => [$jasa => '1']]), 'Item belum siap');
    $reject(fn () => $save(['qty' => [4294967295 => '1']]), 'Item bukan milik nota');
    $reject(fn () => $save(['qty' => [$item => '2.26']]), 'qty melebihi sisa');
    $reject(fn () => $save(['nama_pengambil' => ' ']), 'Nama pengambil wajib');
    $revision = $service->state($id)['revision'];
    $failure = new PickupFailureConnection(array_replace(config('Database')->default, ['hostname' => getenv('PORTAL_TEST_DB_HOST') ?: '127.0.0.1', 'username' => getenv('PORTAL_TEST_DB_USER') ?: 'root', 'password' => getenv('PORTAL_TEST_DB_PASSWORD') ?: '', 'database' => 'portal_ma_test', 'DBDriver' => 'MySQLi', 'DBPrefix' => '', 'pConnect' => false]));
    PrintingMigrationTarget::verify($failure, 'portal_ma_test');
    try {
        (new PrintingPickupService($failure))->manual($id, $input + ['revision' => $revision], $actor);
        throw new LogicException('Expected commit failure');
    } catch (RuntimeException $e) {
        $assert($service->state($id)['revision'] === $revision && !$db->table('dp_pengambilan')->where('nota_id', $id)->countAllResults(), 'Commit failure rolls back header, details and item updates');
    }
    $pickup = $save();
    $assert($pickup > 0 && (int) $service->state($id)['header']['status_barang'] === 2, 'Pengambilan sebagian sebelum lunas');
    $reject(fn () => $save(['revision' => $revision]), 'Data pengambilan berubah');
    $save(['semua' => '1']);
    $state = $service->state($id);
    $assert((int) $state['header']['status_barang'] === 1 && $state['items'][0]['qty_diambil'] === '2.25' && $state['items'][1]['qty_diambil'] === '0.00', 'Ambil semua mempertahankan presisi dan tidak menghitung Jasa');
    $rows = $db->table('dp_pengambilan p')->select('p.no_spb,d.qty')->join('dp_pengambilan_isi d', 'd.pengambilan_id=p.id')->where('p.nota_id', $id)->orderBy('p.id')->get()->getResultArray();
    $assert(array_column($rows, 'qty') === ['1.10', '1.15'] && array_column($rows, 'no_spb') === [null, null], 'Dua kejadian manual dan qty detail tepat');
    $assert(!$db->table('dp_cetak_isi')->whereIn('nota_isi_id', [$item, $jasa])->countAllResults(), 'Tidak ada produksi fiktif');
    $current = static fn () => $service->state($id)['revision'];
    $reason = ['alasan' => 'Salah input'];
    $cancel = static fn (int $key) => $service->correct($id, $key, $reason + ['revision' => $current()], $actor, true);
    $cancel($pickup);
    $assert($service->state($id)['items'][0]['qty_diambil'] === '1.15', 'Batal mengurangi kontribusi tanpa menghapus detail');
    $assert($db->table('dp_pengambilan_isi')->where('pengambilan_id', $pickup)->countAllResults() === 1, 'Detail asli tetap ada');
    $beforeSpb = $current();
    $spb = $service->record($id, $input + ['revision' => $beforeSpb], $actor, true);
    $number = $db->table('dp_pengambilan')->where('id', $spb)->get()->getRow()->no_spb;
    $assert(preg_match('/^SPB-[0-9]{5,10}$/', $number) === 1, 'SPB bernomor otomatis');
    $service->correct($id, $spb, ['qty' => [$item => '0.65'], 'revision' => $current()] + $input + $reason, $actor, false);
    $assert($service->state($id)['items'][0]['qty_diambil'] === '1.80', 'Koreksi qty hanya mengganti kontribusi transaksi terkait');
    $cancel($spb);
    $reject(fn () => $save(['revision' => $beforeSpb]), 'Data pengambilan berubah');
    $assert($db->table('dp_pengambilan')->where('id', $spb)->get()->getRow()->no_spb === $number, 'Pembatalan tidak menghapus nomor SPB');
    $assert($db->table('dp_pengambilan_log')->where('pengambilan_id', $spb)->countAllResults() === 2, 'Koreksi dan batal tercatat terpisah');
    $runner = PrintingMigrationTarget::runner($db, 'portal_ma_test');
    try {
        $runner->force(APPPATH . 'Database/Migrations/2026-12-02-000003_AddPrintingPickupAudit.php', 'App');
        throw new LogicException('Rollback histori semestinya ditolak');
    } catch (RuntimeException $e) {
        $assert(str_contains($e->getMessage(), 'histori koreksi'), 'Rollback migration menolak histori aktif');
    }
    $db->table('dp_nota_isi')->where('id', $item)->update(['qty_diambil' => '1.35']);
    $withAnchor = $service->record($id, ['qty' => [$item => '0.90'], 'revision' => $current()] + $input, $actor, true);
    $cancel($withAnchor);
    $assert($service->state($id)['items'][0]['qty_diambil'] === '1.35', 'Saldo historis legacy tidak dihapus oleh pembatalan modern');
    $race = static function (array $jobs) use ($actorId): array {
        $procs = [];
        foreach ($jobs as $job) {
            $proc = proc_open([PHP_BINARY, __FILE__, 'worker', json_encode($job + ['actor' => $actorId], JSON_THROW_ON_ERROR)], [0 => ['pipe','r'], 1 => ['pipe','w'], 2 => ['pipe','w']], $pipes);
            if (!is_resource($proc)) throw new RuntimeException('Worker tidak berjalan.');
            fclose($pipes[0]); $procs[] = [$proc, $pipes];
        }
        $outputs = [];
        foreach ($procs as [$proc, $pipes]) {
            $outputs[] = stream_get_contents($pipes[1]); $error = stream_get_contents($pipes[2]);
            fclose($pipes[1]); fclose($pipes[2]);
            if (proc_close($proc) !== 0) throw new RuntimeException($error);
        }
        sort($outputs);
        return $outputs;
    };
    $job = ['nota' => $id, 'input' => ['qty' => [$item => '0.25'], 'revision' => $current()] + $input];
    $expected = ['Data pengambilan berubah. Periksa kembali.', 'saved'];
    $assert($race([$job, $job]) === $expected, 'Dua koneksi dengan revisi sama hanya menerbitkan satu SPB');
    $latest = (int) $db->table('dp_pengambilan')->where('nota_id', $id)->orderBy('id', 'DESC')->get()->getRow()->id;
    $job['input']['revision'] = $current();
    $assert($race([$job, $job + ['cancel' => $latest]]) === $expected, 'Koreksi dan pengambilan bersamaan tidak memakai revisi yang sama');
    $second = $insert('dp_nota', ['no_nota' => substr($tag, 0, 8) . 'b', 'konsumen_id' => $consumer, 'tgl_nota' => '1005-01-01', 'total' => 500]);
    $secondItem = $insert('dp_nota_isi', ['nota_id' => $second, 'urutan_item' => 1, 'kode' => $tag . 'b.01', 'produk_id' => $product, 'tema' => $tag, 'qty' => 3, 'kategori_snapshot' => 0, 'rumus_snapshot' => 1, 'status_cetak' => 4]);
    $secondJob = ['nota' => $second, 'input' => ['qty' => [$secondItem => '0.50'], 'revision' => $service->state($second)['revision']] + $input];
    $reject(fn () => $service->record($second, $secondJob['input'], $actor, true), 'harus bilangan bulat');
    $secondJob['input']['qty'][$secondItem] = '1';
    $job['input']['revision'] = $current();
    $assert($race([$job, $secondJob]) === ['saved', 'saved'], 'Dua nota bersamaan mendapat nomor SPB yang berbeda');
} finally {
    if (isset($second)) $db->table('dp_pengambilan')->where('nota_id', $second)->delete();
    if (isset($id)) {
        $db->query('DELETE l FROM dp_pengambilan_log l JOIN dp_pengambilan p ON p.id=l.pengambilan_id WHERE p.nota_id=?', [$id]);
        $db->table('dp_pengambilan')->where('nota_id', $id)->delete();
    }
    foreach (array_reverse($fixtures) as [$table, $key]) $db->table($table)->where('id', $key)->delete();
}