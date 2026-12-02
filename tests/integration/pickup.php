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
} finally {
    if (isset($id)) $db->table('dp_pengambilan')->where('nota_id', $id)->delete();
    foreach (array_reverse($fixtures) as [$table, $key]) $db->table($table)->where('id', $key)->delete();
}