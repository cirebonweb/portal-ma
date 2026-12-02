<?php

use App\Libraries\PrintingOfferService;
use CodeIgniter\Shield\Entities\User;

$_SERVER['CI_ENVIRONMENT'] = 'testing';
ob_start();
require dirname(__DIR__, 2) . '/vendor/codeigniter4/framework/system/Test/bootstrap.php';
require dirname(__DIR__) . '/_support/PrintingMigrationTarget.php';
set_exception_handler(static function (Throwable $e): void { fwrite(STDERR, (string) $e); exit(1); });

$db = PrintingMigrationTarget::connect('portal_ma_test');
$settings = new \CodeIgniter\Settings\Config\Settings();
$settings->handlers = [];
\Config\Services::injectMock('settings', new \CodeIgniter\Settings\Settings($settings));
config('Printing')->diskonMaksPersen = '10';

function actor(int $id, string $group): User
{
    $user = new User(['id' => $id]);
    $user->setGroupsCache([$group]);
    $user->setPermissionsCache([]);
    return $user;
}

function assertOffer(bool $ok, string $label): void
{
    if (!$ok) throw new RuntimeException('FAIL ' . $label);
    echo "PASS $label\n";
}

function denied(callable $call, string $reason): void
{
    try { $call(); } catch (DomainException $e) {
        assertOffer(str_contains($e->getMessage(), $reason), $reason . ': ' . $e->getMessage());
        return;
    }
    throw new LogicException('Expected rejection: ' . $reason);
}

class OfferTestConnection extends \CodeIgniter\Database\MySQLi\Connection
{
    public string $ready;
    public string $release;
    public bool $fail = false;
    public ?int $offer = null;

    public function transCommit(): bool
    {
        if ($this->fail) {
            $row = $this->query('SELECT n.id,p.status FROM dp_nota n JOIN dp_penawaran p ON p.id=n.penawaran_id WHERE p.id=?', [$this->offer])->getRow();
            if (!$row || (int) $row->status !== 4 || !$this->table('dp_nota_isi')->where('nota_id', $row->id)->countAllResults()) throw new LogicException('Fault before header/item/status were written');
            return false;
        }
        file_put_contents($this->ready, 'ready');
        for ($i = 0; $i < 300 && !is_file($this->release); ++$i) usleep(50000);
        if (!is_file($this->release)) throw new RuntimeException('Barrier timeout');
        return parent::transCommit();
    }
}
class OfferTestBuilder extends \CodeIgniter\Database\MySQLi\Builder {}
class OfferTestResult extends \CodeIgniter\Database\MySQLi\Result {}

function testConnection(): OfferTestConnection
{
    $conn = new OfferTestConnection(array_replace(config('Database')->default, [
        'hostname' => getenv('PORTAL_TEST_DB_HOST') ?: '127.0.0.1', 'port' => (int) (getenv('PORTAL_TEST_DB_PORT') ?: 3306),
        'username' => getenv('PORTAL_TEST_DB_USER') ?: 'root', 'password' => getenv('PORTAL_TEST_DB_PASSWORD') ?: '',
        'database' => 'portal_ma_test', 'DBPrefix' => '', 'pConnect' => false,
    ]));
    PrintingMigrationTarget::verify($conn, 'portal_ma_test');
    return $conn;
}

if (($argv[1] ?? '') === 'worker') {
    $job = json_decode(file_get_contents($argv[2]), true, 32, JSON_THROW_ON_ERROR);
    if ($job['hold']) {
        $db = testConnection(); $db->ready = $argv[2] . '.ready'; $db->release = $argv[2] . '.release';
    }
    $service = new PrintingOfferService($db);
    file_put_contents($argv[2] . '.started', 'started');
    try {
        $result = $job['kind'] === 'convert' ? $service->convert($job['id'], $job['input'], actor($job['actor'], 'manajemen'))
            : $service->save($job['id'], $job['input'], actor($job['actor'], 'manajemen'), $job['hash']);
        file_put_contents($argv[2] . '.result', json_encode(['success' => $result]));
    } catch (DomainException $e) { file_put_contents($argv[2] . '.result', json_encode(['denied' => $e->getMessage()])); }
    exit(0);
}

$tag = 'o9h' . bin2hex(random_bytes(4));
$service = new PrintingOfferService($db);
$runner = PrintingMigrationTarget::runner($db, 'portal_ma_test');
$ids = $users = [];
$consumer = $product = $finishing = $type = null;
$revision = static fn (int $id): array => ['revision' => $service->state($id)['revision']];
$allocator = static fn (string $code): ?array => $db->table('dp_nomor_urut')->where('kode', $code)->get()->getRowArray();

try {
    foreach (['admin_keuangan', 'supervisor', 'manajemen', 'operator', 'cs'] as $group) {
        $db->table('users')->insert(['username' => "$tag-$group", 'active' => 1]);
        $users[$group] = actor((int) $db->insertID(), $group);
    }
    $admin = $users['admin_keuangan']; $supervisor = $users['supervisor']; $management = $users['manajemen'];
    $db->table('konsumen_tipe')->insert(['nama' => $tag]); $type = (int) $db->insertID();
    $db->table('konsumen')->insert(['konsumen_tipe_id' => $type, 'nama' => $tag, 'divisi' => 1]); $consumer = (int) $db->insertID();
    $db->table('dp_produk')->insert(['nama' => $tag, 'kategori' => 0, 'rumus' => 0, 'lebar' => 0, 'panjang' => 0, 'harga' => 35000,
        'hpp' => 5000, 'status' => 1, 'promo' => 1000, 'promo_awal' => date('Y-m-d'), 'promo_akhir' => date('Y-m-d')]); $product = (int) $db->insertID();
    $db->table('dp_finishing')->insert(['nama' => $tag, 'status' => 1]); $finishing = (int) $db->insertID();
    $today = date('Y-m-d');
    $base = ['konsumen_id' => $consumer, 'tgl_nota' => $today, 'berlaku_sampai' => $today, 'diskon_mode' => 'nominal', 'diskon' => '1',
        'items' => [['produk_id' => $product, 'tema' => $tag, 'lebar' => '1.10', 'panjang' => '1.20', 'qty' => '2',
            'finishing_id' => $finishing, 'target_selesai' => $today]]];
    $save = static function (array $input, ?int $id = null) use ($service, $admin, &$ids): int {
        $id = $service->save($id, $input, $admin, $service->preview($id, $input, $admin)['hash']);
        $ids[] = $id;
        return $id;
    };
    $approve = static fn (int $id) => $service->decide($id, $revision($id), $admin, true);
    $validate = static fn (int $id) => $service->validateDiscount($id, $revision($id) + ['konfirmasi_h07' => '1', 'diskon_validasi_user_id' => $admin->id], $supervisor);

    denied(fn () => $service->preview(null, $base, $users['cs']), 'H01');
    $first = $save($base); $before = $service->state($first);
    $edited = array_replace($base, $revision($first));
    assertOffer($save($edited, $first) === $first, 'revisi sebelum H02 mempertahankan nomor');
    $after = $service->state($first);
    foreach (['promo_nominal', 'lebar', 'panjang', 'qty', 'finishing_id', 'target_selesai', 'kategori_snapshot', 'rumus_snapshot'] as $field) {
        assertOffer($before['items'][0][$field] === $after['items'][0][$field], "revisi mempertahankan $field");
    }
    assertOffer((int) $after['header']['diskon_nominal'] === 1 && $after['header']['diskon_persen'] === '0.00', 'nominal Rp1 tidak diturunkan dari persen 0,00');
    denied(fn () => $service->decide($first, ['revision' => $before['revision']], $admin, true), 'berubah');
    denied(fn () => $service->decide($first, $revision($first), $users['operator'], true), 'H02');
    $approve($first);
    assertOffer($service->state($first)['status'] === 1, 'tanggal berlaku hari ini tetap inklusif');
    $db->table('dp_penawaran')->where('id', $first)->update(['berlaku_sampai' => date('Y-m-d', strtotime('-1 day'))]);
    denied(fn () => $service->convert($first, $revision($first), $admin), 'masih berlaku');
    $reject = $save($base); $service->decide($reject, $revision($reject), $admin, false);
    denied(fn () => $service->convert($reject, $revision($reject), $admin), 'harus disetujui');

    $legacy = $save($base);
    $db->table('dp_penawaran_isi')->where('penawaran_id', $legacy)->update(['kategori_snapshot' => null, 'rumus_snapshot' => null]);
    denied(fn () => $approve($legacy), 'Snapshot');
    assertOffer($save(array_replace($base, $revision($legacy)), $legacy) === $legacy, 'legacy pulih melalui revisi eksplisit');
    $approve($legacy);

    $special = array_replace($base, ['diskon' => '12000']);
    $id = $save($special); $old = $revision($id);
    denied(fn () => $service->decide($id, $old + ['konfirmasi_h07' => '1'], $admin, true), 'H07');
    denied(fn () => $service->validateDiscount($id, $old + ['konfirmasi_h07' => '1'], $admin), 'H07');
    $validate($id);
    denied(fn () => $service->decide($id, $old, $admin, true), 'berubah');
    $save(array_replace($special, $revision($id)), $id);
    assertOffer($service->state($id)['header']['diskon_validasi_at'] === null, 'revisi membatalkan H07');
    denied(fn () => $approve($id), 'H07');
    $validate($id); $approve($id);
    $prior = $service->state($id)['header'];
    $replace = $save(array_replace($special, $revision($id)), $id);
    assertOffer($replace !== $id && $service->state($id)['replacement'] === $replace && $service->state($replace)['header']['diskon_validasi_at'] === null, 'pengganti bernomor baru tanpa H07 warisan');
    assertOffer($service->state($id)['header']['diskon_validasi_at'] === $prior['diskon_validasi_at'], 'histori validator lama tetap utuh');
    denied(fn () => $service->convert($id, $revision($id), $admin), 'digantikan');

    $id = $save($special); $validate($id); $approve($id); $state = $service->state($id);
    foreach (['kategori' => 1, 'rumus' => 1, 'lebar' => '2.00', 'hpp' => 90000] as $field => $value) {
        $origin = $db->table('dp_produk')->where('id', $product)->get()->getRowArray()[$field];
        $db->table('dp_produk')->where('id', $product)->update([$field => $value]);
        denied(fn () => $service->convert($id, $revision($id), $admin), match ($field) {'lebar' => 'Ukuran', 'hpp' => 'Margin', default => 'Snapshot'});
        $db->table('dp_produk')->where('id', $product)->update([$field => $origin]);
    }
    $db->table('dp_produk')->where('id', $product)->update(['harga' => 89000, 'hpp' => 6000]);
    $oldAllocator = $allocator('nota'); $oldCount = $db->table('dp_nota')->countAllResults();
    $fault = testConnection(); $fault->fail = true; $fault->offer = $id;
    try { (new PrintingOfferService($fault))->convert($id, $revision($id), $admin); throw new LogicException('Fault unexpectedly committed'); }
    catch (RuntimeException $e) { assertOffer($e->getMessage() === 'Transaksi Penawaran gagal.', 'commit fault setelah nomor/header/item/status'); }
    finally { $fault->close(); }
    assertOffer($oldAllocator === $allocator('nota') && $oldCount === $db->table('dp_nota')->countAllResults()
        && $state === $service->state($id), 'rollback allocator, Nota, relasi dan status');
    $result = $service->convert($id, $revision($id), $admin);
    $note = $db->table('dp_nota')->where('id', $result['id'])->get()->getRowArray();
    $item = $db->table('dp_nota_isi')->where('nota_id', $result['id'])->get()->getRowArray();
    foreach (['subtotal', 'diskon_persen', 'diskon_nominal', 'diskon_efektif', 'total'] as $field) assertOffer($note[$field] === $state['header'][$field], "konversi menyalin $field");
    assertOffer($item['harga'] === $state['items'][0]['harga'] && $item['promo_nominal'] === $state['items'][0]['promo_nominal'] && (int) $item['hpp_total'] === 15840, 'harga/promo disetujui dan HPP terkini dari spesifikasi');
    assertOffer((int) $note['user_buat'] === (int) $admin->id && (int) $note['diskon_validasi_user_id'] === (int) $supervisor->id
        && $note['diskon_validasi_at'] === $state['header']['diskon_validasi_at'], 'H02 tanpa H07 meneruskan aktor/waktu H07 yang asli');

    $free = $save(array_replace($base, ['diskon_mode' => 'persen', 'diskon' => '100']));
    denied(fn () => $approve($free), 'H07');
    $validate($free); $approve($free);
    $service->convert($free, $revision($free), $management);
    assertOffer($service->state($free)['status'] === 4, 'diskon 100% sah; Manajemen H02 tanpa H03');
    $nowSpecial = $save(array_replace($base, ['diskon_mode' => 'persen', 'diskon' => '5']));
    $approve($nowSpecial); config('Printing')->diskonMaksPersen = '1';
    denied(fn () => $service->convert($nowSpecial, $revision($nowSpecial), $admin), 'H07');
    $validate($nowSpecial); $service->convert($nowSpecial, $revision($nowSpecial), $admin);
    config('Printing')->diskonMaksPersen = '10';

    foreach (['000005_AddPrintingOfferItemSnapshot' => 'snapshot', '000006_AddPrintingOfferDiscountValidation' => 'H07'] as $version => $reason) {
        try { $runner->force(APPPATH . 'Database/Migrations/2026-12-02-' . $version . '.php', 'App'); throw new LogicException('Histori hilang'); }
        catch (RuntimeException $e) { assertOffer(str_contains($e->getMessage(), $reason), "rollback histori $reason ditolak"); }
    }

    foreach ([['convert','convert'], ['convert','revise'], ['revise','convert']] as [$winner, $loser]) {
        $race = $save($base); $approve($race);
        $input = array_replace($base, $revision($race));
        $hash = $service->preview($race, $input, $management)['hash'];
        $files = $procs = [];
        $wait = static function (string $path): void {
            for ($i = 0; $i < 120; ++$i) { clearstatcache(true, $path); if (is_file($path)) return; usleep(50000); }
            throw new RuntimeException('Barrier timeout: ' . $path);
        };
        try {
            foreach ([$winner, $loser] as $key => $kind) {
                $file = tempnam(sys_get_temp_dir(), 'offer-race-'); $files[] = $file;
                file_put_contents($file, json_encode(['hold' => $key === 0, 'kind' => $kind, 'actor' => $management->id, 'id' => $race, 'input' => $input, 'hash' => $hash]));
                $procs[] = proc_open([PHP_BINARY, __FILE__, 'worker', $file], [0 => ['pipe','r'], 1 => ['file', $file . '.log','a'], 2 => ['file', $file . '.log','a']], $pipes);
                if (!is_resource($procs[$key])) throw new RuntimeException('Worker gagal mulai');
                fclose($pipes[0]);
                $wait($file . ($key === 0 ? '.ready' : '.started'));
            }
            usleep(200000);
            assertOffer(!is_file($files[1] . '.result') && proc_get_status($procs[1])['running'], "$loser menunggu lock $winner");
            touch($files[0] . '.release');
            foreach ($files as $key => $file) {
                $wait($file . '.result');
                $out = json_decode(file_get_contents($file . '.result'), true, 32, JSON_THROW_ON_ERROR);
                assertOffer(isset($out[$key === 0 ? 'success' : 'denied']), "race $winner / $loser proses $key");
            }
            $end = $service->state($race);
            assertOffer(($winner === 'convert' ? $end['status'] === 4 && $end['replacement'] === null : $end['status'] === 1 && $end['replacement'] !== null)
                && $db->table('dp_nota')->where('penawaran_id', $race)->countAllResults() === ($winner === 'convert' ? 1 : 0), 'race status dan relasi konsisten');
        } finally {
            if ($files) touch($files[0] . '.release');
            foreach ($procs as $proc) if (is_resource($proc)) proc_close($proc);
            foreach ($files as $file) foreach (['','.ready','.started','.release','.result','.log'] as $suffix) if (is_file($file . $suffix)) unlink($file . $suffix);
        }
    }
    echo "SUCCESS: Penawaran MariaDB\n";
} finally {
    if ($consumer !== null) {
        foreach ($db->table('dp_nota')->where('konsumen_id', $consumer)->get()->getResultArray() as $note) {
            $db->table('dp_nota_isi')->where('nota_id', $note['id'])->delete(); $db->table('dp_nota')->where('id', $note['id'])->delete();
        }
        foreach ($db->table('dp_penawaran')->where('konsumen_id', $consumer)->orderBy('id', 'DESC')->get()->getResultArray() as $offer) {
            $db->table('dp_penawaran_isi')->where('penawaran_id', $offer['id'])->delete(); $db->table('dp_penawaran')->where('id', $offer['id'])->delete();
        }
        $db->table('konsumen')->where('id', $consumer)->delete();
    }
    if ($product !== null) $db->table('dp_produk')->where('id', $product)->delete();
    if ($finishing !== null) $db->table('dp_finishing')->where('id', $finishing)->delete();
    if ($type !== null) $db->table('konsumen_tipe')->where('id', $type)->delete();
    foreach ($users as $user) $db->table('users')->where('id', $user->id)->delete();
}