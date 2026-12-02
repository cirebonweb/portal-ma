<?php

use App\Libraries\PrintingPaymentProof;
use App\Libraries\PrintingPaymentService;
use CodeIgniter\Shield\Entities\User;

$_SERVER['CI_ENVIRONMENT'] = 'testing';
ob_start();
require dirname(__DIR__, 2) . '/vendor/codeigniter4/framework/system/Test/bootstrap.php';
require dirname(__DIR__) . '/_support/PrintingMigrationTarget.php';
set_exception_handler(static function (Throwable $e): void { fwrite(STDERR, (string) $e); exit(1); });
$db = PrintingMigrationTarget::connect('portal_ma_test');
$settings = new \CodeIgniter\Settings\Config\Settings(); $settings->handlers = [];
\Config\Services::injectMock('settings', new \CodeIgniter\Settings\Settings($settings));
$actor = static function (int $id): User {
    $u = new User(['id' => $id]); $u->setGroupsCache(['cs']); $u->setPermissionsCache([]); return $u;
};
if (($argv[1] ?? '') === 'worker') {
    $data = json_decode($argv[3], true, 32, JSON_THROW_ON_ERROR);
    $service = new class($db) extends PrintingPaymentService {
        protected function insert(string $table, array $row): void { if ($table === 'dp_nota_bayar') usleep(250000); parent::insert($table, $row); }
    };
    try { $result = $service->receive($data, $actor((int) $argv[2]), null); }
    catch (DomainException $e) { $result = ['rejected' => $e->getMessage()]; }
    file_put_contents($argv[4], json_encode($result, JSON_THROW_ON_ERROR));
    exit(0);
}
if (($argv[1] ?? '') === 'refund-worker') {
    [$notaId, $basisId, $revision, $userId] = array_slice($argv, 2);
    $who = new User(['id' => (int) $userId]); $who->setGroupsCache(['manajemen']); $who->setPermissionsCache([]);
    try {
        (new \App\Libraries\PrintingRefundService($db))->record((int) $notaId, (int) $basisId,
            ['aktual' => '1', 'nominal' => '100', 'metode' => '1', 'laporan_id' => '0'], $revision, $who);
        fwrite(STDOUT, 'saved');
    } catch (DomainException $e) { fwrite(STDOUT, $e->getMessage()); }
    exit(0);
}
class PaymentCommitFailureConnection extends \CodeIgniter\Database\MySQLi\Connection { public function transCommit(): bool { return false; } }
class PaymentCommitFailureResult extends \CodeIgniter\Database\MySQLi\Result {}
class PaymentCommitFailureBuilder extends \CodeIgniter\Database\MySQLi\Builder {}
$count = 0;
$check = static function (bool $ok, string $label) use (&$count): void { if (!$ok) throw new RuntimeException('FAIL ' . $label); ++$count; echo "PASS $label\n"; };
$reject = static function (callable $fn, string $message) use ($check): void {
    try { $fn(); } catch (Exception $e) { $check(str_contains($e->getMessage(), $message), $message); return; }
    throw new LogicException('Unexpected success: ' . $message);
};
$prefix = 'p' . bin2hex(random_bytes(3));
$folder = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $prefix;
$day = '1002-01-01'; $dates = [$day,'1002-01-02','1002-01-03','1002-01-04','1002-01-05','1002-01-06','1002-01-07','1002-01-08','1002-01-09'];
if ($db->table('dp_laporan')->whereIn('tanggal', $dates)->countAllResults()) throw new RuntimeException('Reserved fixture dates not empty');
$notaIds = [];
$db->table('users')->insert(['username'=>$prefix,'active'=>1]); $userId = (int) $db->insertID();
$db->table('konsumen_tipe')->insert(['nama'=>$prefix]); $type = (int) $db->insertID();
$db->table('konsumen')->insert(['nama'=>$prefix,'konsumen_tipe_id'=>$type]); $consumer = (int) $db->insertID();
$note = static function (array $fields = []) use ($db, &$notaIds, $prefix, $consumer): int {
    $db->table('dp_nota')->insert($fields + ['konsumen_id'=>$consumer,'no_nota'=>$prefix . count($notaIds),'tgl_nota'=>'1002-01-01','total'=>200,'status_barang'=>1]);
    return $notaIds[] = (int) $db->insertID();
};
$input = static fn (int $id, int $value, int $method = 0, int $shift = 1, string $date = '1002-01-01') => ['nota_id'=>$id,'uang_terima'=>$value,'metode_bayar'=>$method,'shift'=>$shift,'tgl_bayar'=>$date];
$storage = new PrintingPaymentProof($folder);
$proof = ['image'=>imagecreatetruecolor(2, 2),'extension'=>'png'];
$service = new PrintingPaymentService($db, $storage); $u = $actor($userId);
try {
    $id = $note();
    $a = $service->receive($input($id, 25), $u, null);
    $b = $service->receive($input($id, 75, 1), $u, $proof);
    $c = $service->receive($input($id, 100, 2, 2), $u, $proof);
    $check([$a['urutan'],$b['urutan'],$c['urutan']] === [1,2,3] && $c['status_nota'] === 2, 'mixed installments, exact settlement');
    $row = $db->table('dp_nota')->where('id',$id)->get()->getRow();
    $check((int) $row->status_barang === 1 && (int) $row->bayar === 200 && (int) $row->sisa === 0, 'trigger balance and unchanged goods');
    $report = $db->table('dp_laporan')->where('tanggal',$day)->orderBy('shift')->get()->getResultArray();
    $check(count($report) === 2 && (int) $report[0]['pemasukan'] === 100 && (int) $report[0]['tunai'] === 25 && (int) $report[0]['transfer'] === 75 && (int) $report[1]['qris'] === 100, 'one report each shift and by-method aggregate');
    $rows = $db->table('dp_laporan_isi')->where('nota_id',$id)->orderBy('nota_bayar_id')->get()->getResultArray();
    $check(array_map('intval', array_column($rows,'status_bayar')) === [1,1,2] && $rows[2]['keterangan'] === 'Bayar ke-3', 'historical status snapshots');
    $check(array_column($rows, 'nama') === [$prefix, $prefix, $prefix] && $c['bayar'] === '200', 'payment name snapshots and decimal balance');
    $correct = new \App\Libraries\PrintingPaymentCorrection($db, $storage);
    $correctionNota = $note();
    $wrong = $service->receive($input($correctionNota, 50, 1), $u, $proof);
    $wrongRow = $db->table('dp_nota_bayar')->where('id', $wrong['id'])->get()->getRowArray();
    $wrongReport = (int) $db->table('dp_laporan_isi')->where('nota_bayar_id', $wrong['id'])->get()->getRow()->laporan_id;
    // Keep this fixture out of the existing report aggregate assertions.
    $revision = $correct->currentRevision($wrongRow);
    $reject(fn () => $correct->correct($correctionNota, $wrong['id'], $wrongReport, 'metode', $revision, 'uji', 2, null, $u), 'Unggah bukti');
    $correct->correct($correctionNota, $wrong['id'], $wrongReport, 'metode', $revision, 'Tunai sebenarnya', 0, null, $u);
    $changed = $db->table('dp_nota_bayar')->where('id', $wrong['id'])->get()->getRowArray();
    $check((int) $changed['metode_bayar'] === 0 && (string) $changed['uang_bayar'] === '50' && $storage->path($wrongRow['bukti_bayar']) !== null, 'method correction preserves nominal and original proof');
    $reject(fn () => $correct->correct($correctionNota, $wrong['id'], $wrongReport, 'hapus', $revision, 'uji', null, null, $u), 'Pembayaran berubah');
    $correct->correct($correctionNota, $wrong['id'], $wrongReport, 'hapus', $correct->currentRevision($changed), 'Pembayaran salah', null, null, $u);
    $check(\App\Libraries\PrintingPaymentCorrection::archivedOrder($db, $correctionNota) === 1 && !$db->table('dp_nota_bayar')->where('id', $wrong['id'])->countAllResults(), 'delete archives sequence and removes payment');
    $replacement = $service->receive($input($correctionNota, 50, 0, 2), $u, null);
    $check($replacement['urutan'] === 2, 'deleted last sequence not reused even on another shift');
    $replacementRow = $db->table('dp_nota_bayar')->where('id', $replacement['id'])->get()->getRowArray();
    $replacementReport = (int) $db->table('dp_laporan_isi')->where('nota_bayar_id', $replacement['id'])->get()->getRow()->laporan_id;
    $db->table('dp_nota_refund')->insert(['nota_id' => $correctionNota, 'tgl_refund' => $day, 'metode_refund' => 0, 'nominal' => 1, 'status_setor' => 1, 'user_id' => $userId]);
    $reject(fn () => $correct->correct($correctionNota, $replacement['id'], $replacementReport, 'hapus', $correct->currentRevision($replacementRow), 'uji', null, null, $u), 'Nota memiliki refund');
    $correct->correct($correctionNota, $replacement['id'], $replacementReport, 'metode', $correct->currentRevision($replacementRow), 'Transfer aktual', 1, $proof, $u);
    $check((int) $db->table('dp_nota_bayar')->where('id', $replacement['id'])->get()->getRow()->metode_bayar === 1
        && (int) $db->table('dp_nota_refund')->where('nota_id', $correctionNota)->get()->getRow()->nominal === 1, 'method correction after refund leaves refund untouched');
    $db->table('dp_nota_refund')->where('nota_id', $correctionNota)->delete();
    $db->table('dp_laporan_isi')->where('nota_bayar_id', $replacement['id'])->delete();
    $db->table('dp_nota_bayar')->where('id', $replacement['id'])->delete();
    $productName = $prefix . ' jasa';
    $db->table('dp_produk')->insert(['nama' => $productName, 'kategori' => 1, 'rumus' => 1, 'harga' => 500, 'hpp' => 100]);
    $productId = (int) $db->insertID();
    $refundNota = $note(['subtotal' => 1000, 'total' => 1000]);
    $db->table('dp_nota_isi')->insert(['nota_id' => $refundNota, 'urutan_item' => 1, 'kode' => $prefix . '.01', 'produk_id' => $productId,
        'tema' => 'Jasa refund', 'qty' => 2, 'kategori_snapshot' => 1, 'rumus_snapshot' => 1, 'hpp_satuan' => 100, 'hpp_total' => 200,
        'harga' => 500, 'jumlah' => 1000, 'jumlah_bersih' => 1000, 'status_cetak' => 4, 'status_barang' => 1]);
    $refundItem = (int) $db->insertID();
    $receipt = $service->receive($input($refundNota, 750, 0, 1, $dates[8]), $u, null);
    $receiptReport = (int) $db->table('dp_laporan_isi')->where('nota_bayar_id', $receipt['id'])->get()->getRow()->laporan_id;
    $changes = new \App\Libraries\PrintingNotaChanges($db);
    $finance = new User(['id' => $userId]); $finance->setGroupsCache(['admin_keuangan']); $finance->setPermissionsCache([]);
    $edit = ['revision' => $changes->page($refundNota)['revision'], 'items' => [['id' => $refundItem, 'qty' => '1']],
        'refund' => ['aktual' => '1', 'nominal' => '250', 'metode' => '1', 'laporan_id' => (string) $receiptReport]];
    $preview = static fn (array $data, User $who) => \App\Libraries\PrintingNotaService::fingerprint($changes->preview($refundNota, $data, $who));
    $reportBefore = $db->table('dp_laporan')->where('id', $receiptReport)->get()->getRowArray();
    $reject(fn () => $changes->save($refundNota, $edit, $u, $preview($edit, $u)), 'seluruhnya melalui H11');
    $check((int) $db->table('dp_nota')->where('id', $refundNota)->get()->getRow()->total === 1000
        && $db->table('dp_nota_refund_dasar')->where('nota_id', $refundNota)->countAllResults() === 0, 'rejected refund rolls back nota and basis');
    $edit['refund']['laporan_id'] = '0';
    $hash = $preview($edit, $finance);
    $changes->save($refundNota, $edit, $finance, $hash);
    $refund = $db->table('dp_nota_refund')->where('nota_id', $refundNota)->get()->getRowArray();
    $refundBalance = $db->table('dp_nota')->where('id', $refundNota)->get()->getRowArray();
    $check($refund['laporan_id'] === null && $refund['dasar_id'] !== null && (int) $refund['status_setor'] === 1 && (int) $refund['metode_refund'] === 1
        && (int) $refundBalance['bayar'] === 500 && (int) $refundBalance['kelebihan_bayar'] === 0
        && $reportBefore === $db->table('dp_laporan')->where('id', $receiptReport)->get()->getRowArray(), 'H11 leaves old report unchanged and trigger settles excess once');
    $reject(fn () => $changes->save($refundNota, $edit, $finance, $hash), 'Nota berubah');
    $today = date('Y-m-d');
    if ($db->table('dp_laporan')->where('tanggal', $today)->countAllResults()) throw new RuntimeException('Tanggal fixture H10 tidak kosong pada portal_ma_test.');
    $dates[] = $today;
    $db->table('dp_nota_isi')->insert(array_replace($db->table('dp_nota_isi')->where('id', $refundItem)->get()->getRowArray(), [
        'id' => null, 'nota_id' => $note(['subtotal' => 1000, 'total' => 1000]), 'kode' => $prefix . '.02', 'qty' => 2, 'jumlah' => 1000, 'jumlah_bersih' => 1000, 'hpp_total' => 200]));
    $sameDayItem = (int) $db->insertID();
    $sameDayNota = end($notaIds);
    $firstShift = $service->receive($input($sameDayNota, 300, 0, 1, $today), $u, null);
    $secondShift = $service->receive($input($sameDayNota, 450, 0, 2, $today), $u, null);
    $firstReport = (int) $db->table('dp_laporan_isi')->where('nota_bayar_id', $firstShift['id'])->get()->getRow()->laporan_id;
    $secondReport = (int) $db->table('dp_laporan_isi')->where('nota_bayar_id', $secondShift['id'])->get()->getRow()->laporan_id;
    $sameEdit = ['revision' => $changes->page($sameDayNota)['revision'], 'items' => [['id' => $sameDayItem, 'qty' => '1']],
        'refund' => ['aktual' => '1', 'nominal' => '250', 'metode' => '0', 'laporan_id' => (string) $secondReport]];
    $sameHash = \App\Libraries\PrintingNotaService::fingerprint($changes->preview($sameDayNota, $sameEdit, $u));
    // A historical H16 with an open header models the accepted-and-reopened cycle.
    $db->table('dp_laporan_log')->insert(['laporan_id' => $firstReport, 'user_id' => $userId, 'aksi' => 'terima', 'status_sebelum' => 1, 'status_sesudah' => 2]);
    $historicalH16 = (int) $db->insertID();
    $reject(fn () => $changes->save($sameDayNota, $sameEdit, $u, $sameHash), 'seluruhnya melalui H11');
    $db->table('dp_laporan_log')->where('id', $historicalH16)->delete();
    $changes->save($sameDayNota, $sameEdit, $u, $sameHash);
    $sameRefund = $db->table('dp_nota_refund')->where('nota_id', $sameDayNota)->get()->getRowArray();
    $check((int) $sameRefund['laporan_id'] === $secondReport && (int) $sameRefund['status_setor'] === 0
        && (int) $db->table('dp_laporan')->where('id', $secondReport)->get()->getRow()->tunai === 200
        && (int) $db->table('dp_laporan')->where('id', $firstReport)->get()->getRow()->tunai === 300, 'H10 changes only the explicitly chosen related shift');
    $deferredNota = $note(['subtotal' => 1000, 'total' => 1000]);
    $db->table('dp_nota_isi')->insert(array_replace($db->table('dp_nota_isi')->where('id', $refundItem)->get()->getRowArray(), [
        'id' => null, 'nota_id' => $deferredNota, 'kode' => $prefix . '.03', 'qty' => 2, 'jumlah' => 1000, 'jumlah_bersih' => 1000, 'hpp_total' => 200]));
    $deferredItem = (int) $db->insertID();
    $deferredReceipt = $service->receive($input($deferredNota, 750, 0, 1, $today), $u, null);
    $deferredEdit = ['revision' => $changes->page($deferredNota)['revision'], 'items' => [['id' => $deferredItem, 'qty' => '1']]];
    $changes->save($deferredNota, $deferredEdit, $u, \App\Libraries\PrintingNotaService::fingerprint($changes->preview($deferredNota, $deferredEdit, $u)));
    $refundService = new \App\Libraries\PrintingRefundService($db);
    $basis = $refundService->page($deferredNota)['bases'][0];
    $check((int) $basis['nominal'] === 250 && $basis['maximum'] === 250 && (int) $basis['refunded'] === 0, 'edit creates basis without recording a planned refund');
    $receiptRow = $db->table('dp_nota_bayar')->where('id', $deferredReceipt['id'])->get()->getRowArray();
    $reject(fn () => $correct->correct($deferredNota, $deferredReceipt['id'], $firstReport, 'hapus', $correct->currentRevision($receiptRow), 'salah input', null, null, $u), 'membuat dasar refund tidak sah');
    $db->table('dp_nota_refund_dasar')->where('id', $basis['id'])->update(['created_at' => date('Y-m-d H:i:s', strtotime('-1 day'))]);
    $basis = $refundService->page($deferredNota)['bases'][0];
    $management = new User(['id' => $userId]); $management->setGroupsCache(['manajemen']); $management->setPermissionsCache([]);
    $record = ['aktual' => '1', 'nominal' => '100', 'metode' => '1', 'laporan_id' => '0'];
    $reject(fn () => $refundService->record($refundNota, (int) $basis['id'], $record, $basis['revision'], $management), 'Dasar refund tidak sah');
    $reject(fn () => $refundService->record($deferredNota, (int) $basis['id'], array_replace($record, ['nominal' => '251']), $basis['revision'], $management), 'melebihi sisa dasar');
    $workers = [];
    try {
        for ($i = 0; $i < 2; ++$i) {
            $proc = proc_open([PHP_BINARY, __FILE__, 'refund-worker', (string) $deferredNota, (string) $basis['id'], $basis['revision'], (string) $userId],
                [STDIN, ['pipe', 'w'], STDERR], $pipes);
            if (!is_resource($proc)) throw new RuntimeException('Refund worker failed to start.');
            $workers[] = [$proc, $pipes[1]];
        }
        $results = [];
        foreach ($workers as $i => [$proc, $output]) {
            $results[] = stream_get_contents($output); fclose($output);
            $code = proc_close($proc); unset($workers[$i]);
            if ($code !== 0) throw new RuntimeException('Refund worker failed.');
        }
        sort($results);
        $check($results === ['Saldo atau dasar refund berubah; muat ulang sebelum mencatat.', 'saved'], 'concurrent refund with same revision is recorded only once');
    } finally { foreach ($workers as [$proc, $output]) { fclose($output); proc_terminate($proc); proc_close($proc); } }
    $reject(fn () => $refundService->record($deferredNota, (int) $basis['id'], $record, $basis['revision'], $management), 'Saldo atau dasar refund berubah');
    $left = $refundService->page($deferredNota)['bases'][0];
    $check($left['maximum'] === 150, 'H11 without H04 on next day after edit leaves remaining basis');
    $db->table('dp_nota')->where('id', $deferredNota)->update(['total' => 575]);
    $reject(fn () => $refundService->record($deferredNota, (int) $basis['id'], $record, $left['revision'], $management), 'Saldo atau dasar refund berubah');
    $less = $refundService->page($deferredNota)['bases'][0];
    $check($less['maximum'] === 75, 'actual excess caps a larger remaining basis');
    $reject(fn () => $refundService->record($deferredNota, (int) $basis['id'], $record, $less['revision'], $management), 'melebihi sisa dasar');
    $db->table('dp_nota')->where('id', $deferredNota)->update(['total' => 500]);
    $left = $refundService->page($deferredNota)['bases'][0];
    $refundService->record($deferredNota, (int) $basis['id'], array_replace($record, ['nominal' => '150']), $left['revision'], $management);
    $used = $refundService->page($deferredNota)['bases'][0];
    $reject(fn () => $refundService->record($deferredNota, (int) $basis['id'], $record, $used['revision'], $management), 'melebihi sisa dasar');
    $oldExcess = $note(['subtotal' => 1000, 'total' => 1000, 'status_nota' => 1]);
    $db->table('dp_nota_isi')->insert(array_replace($db->table('dp_nota_isi')->where('id', $refundItem)->get()->getRowArray(), [
        'id' => null, 'nota_id' => $oldExcess, 'kode' => $prefix . '.04', 'qty' => 2, 'jumlah' => 1000, 'jumlah_bersih' => 1000, 'hpp_total' => 200]));
    $oldItem = (int) $db->insertID();
    $db->table('dp_nota_bayar')->insert(['nota_id' => $oldExcess, 'tgl_bayar' => $dates[8], 'uang_bayar' => 1100]);
    $oldEdit = ['revision' => $changes->page($oldExcess)['revision'], 'items' => [['id' => $oldItem, 'qty' => '1']]];
    $changes->save($oldExcess, $oldEdit, $u, \App\Libraries\PrintingNotaService::fingerprint($changes->preview($oldExcess, $oldEdit, $u)));
    $oldState = $refundService->page($oldExcess);
    $check((int) $oldState['nota']['kelebihan_bayar'] === 600 && $oldState['bases'][0]['maximum'] === 500, 'existing excess is excluded from the persisted new basis');
    $row = $db->table('dp_nota_bayar')->where('id',$b['id'])->get()->getRow();
    $check($row->tgl_bayar === $day && !str_starts_with($row->created_at,$day) && (int) $row->user_id === $userId && $storage->path($row->bukti_bayar) !== null, 'timestamp, actor, private evidence');
    $cash = $service->receive($input($note(),250), $u, null);
    $transfer = $service->receive($input($note(),250,1), $u, $proof);
    $check($cash['uang_kembali'] === 50 && $cash['uang_bayar'] === 200 && $transfer['selisih_transfer_di_luar'] && $transfer['uang_terima'] === 200 && $transfer['uang_kembali'] === 0, 'cash change and E08');
    foreach ([$id,$note(['status_nota'=>3]),$note(['total'=>0,'status_nota'=>2])] as $blocked) $reject(fn () => $service->receive($input($blocked,1), $u,null), 'Nota tidak menerima pembayaran');
    $available = $note();
    $reject(fn () => $service->receive($input($available,1,0,0),$u,null), 'Shift');
    $reject(fn () => $service->receive($input($available,4294967296),$u,null), 'Uang terima');
    $reject(fn () => $service->receive($input($available,1,1),$u,null), 'Bukti pembayaran');
    $reject(fn () => $service->receive($input($available,201,2),$u,$proof), 'QRIS');
    foreach ([[1,0],[2,0],[0,1]] as $i=>[$status,$legacy]) {
        $db->table('dp_laporan')->insert(['tanggal'=>$dates[$i+1],'shift'=>1,'status'=>$status,'is_legacy'=>$legacy]);
        $reject(fn () => $service->receive($input($available,1,0,1,$dates[$i+1]),$u,null), 'Laporan tujuan tidak terbuka');
    }
    $legacy = $note(['is_legacy'=>1,'legacy_bayar'=>60,'status_nota'=>1]);
    $check((int) $service->receive($input($legacy,10),$u,null)['bayar'] === 70, 'legacy anchor plus new delta');
    $broken = new class($folder) extends PrintingPaymentProof { public function save(array $proof): string { throw new RuntimeException('file fault'); } };
    $reject(fn () => (new PrintingPaymentService($db,$broken))->receive($input($available,10,1,1,$dates[4]),$u,$proof), 'file fault');
    foreach (['dp_nota_bayar','dp_laporan_isi'] as $table) {
        $fault = new class($db,$storage,$table) extends PrintingPaymentService {
            public function __construct($db,$proof,private string $fault) { parent::__construct($db,$proof); }
            protected function insert(string $table,array $row): void { parent::insert($table,$row); if ($this->fault === $table) throw new RuntimeException('insert fault'); }
        };
        $before = count(glob($folder . '/*'));
        $reject(fn () => $fault->receive($input($available,10,1,1,$dates[4]),$u,$proof), 'insert fault');
        $check(count(glob($folder . '/*')) === $before, 'rollback deletes proof ' . $table);
    }
    $params = array_replace(config('Database')->default, ['hostname'=>getenv('PORTAL_TEST_DB_HOST') ?: '127.0.0.1','username'=>getenv('PORTAL_TEST_DB_USER') ?: 'root','password'=>getenv('PORTAL_TEST_DB_PASSWORD') ?: '','database'=>'portal_ma_test','DBPrefix'=>'','strictOn'=>true]);
    $commitDb = new PaymentCommitFailureConnection($params); PrintingMigrationTarget::verify($commitDb,'portal_ma_test');
    $before = count(glob($folder . '/*'));
    $reject(fn () => (new PrintingPaymentService($commitDb,$storage))->receive($input($available,10,1,1,$dates[4]),$u,$proof), 'Hasil commit pembayaran tidak dapat dipastikan');
    $commitDb->close();
    $check(count(glob($folder . '/*')) === $before + 1 && !$db->table('dp_laporan')->where('tanggal',$dates[4])->countAllResults() && !$db->table('dp_nota_bayar')->where('nota_id',$available)->countAllResults(), 'ambiguous commit preserves proof even when database rolled back');
    $race = static function (array $inputs) use ($check,$userId): array {
        $children = []; $outputs = [];
        try {
            foreach ($inputs as $payload) {
                $file = tempnam(sys_get_temp_dir(),'ma9e'); $outputs[] = $file;
                $children[] = proc_open([PHP_BINARY,__FILE__,'worker',(string) $userId,json_encode($payload),$file], [STDIN,STDOUT,STDERR],$pipes);
            }
            foreach ($children as $k=>$child) { $check(is_resource($child) && proc_close($child) === 0, 'independent worker complete'); unset($children[$k]); }
            return array_map(static fn ($file)=>json_decode(file_get_contents($file),true,32,JSON_THROW_ON_ERROR),$outputs);
        } finally { foreach ($children as $child) if (is_resource($child)) proc_close($child); foreach ($outputs as $file) unlink($file); }
    };
    $same = $note(); $results = $race([$input($same,200,0,1,$dates[5]),$input($same,200,0,1,$dates[5])]);
    $check(count(array_filter($results,static fn ($r)=>isset($r['rejected']))) === 1 && $db->table('dp_nota_bayar')->where('nota_id',$same)->countAllResults() === 1, 'same note serialized, no overpayment');
    $results = $race([$input($note(),50,0,1,$dates[6]),$input($note(),70,0,1,$dates[6])]);
    $check(isset($results[0]['id'],$results[1]['id']) && $db->table('dp_laporan')->where('tanggal',$dates[6])->countAllResults() === 1 && (int) $db->table('dp_laporan')->where('tanggal',$dates[6])->get()->getRow()->pemasukan === 120, 'different notes share one correct report');
    echo "SUCCESS: $count payment assertions\n";
} finally {
    if ($notaIds) {
        $db->table('dp_nota_refund')->whereIn('nota_id',$notaIds)->delete();
        $db->table('dp_nota_refund_dasar')->whereIn('nota_id',$notaIds)->delete();
        $db->table('dp_laporan_isi')->whereIn('nota_id',$notaIds)->delete();
        $db->table('dp_nota_bayar')->whereIn('nota_id',$notaIds)->delete();
        $db->table('dp_nota_isi')->whereIn('nota_id',$notaIds)->delete();
        $db->table('dp_nota')->whereIn('id',$notaIds)->delete();
    }
    if (isset($productId)) $db->table('dp_produk')->where('id', $productId)->delete();
    $db->table('dp_laporan')->whereIn('tanggal',$dates)->delete();
    $db->table('konsumen')->where('id',$consumer)->delete(); $db->table('konsumen_tipe')->where('id',$type)->delete(); $db->table('users')->where('id',$userId)->delete();
    foreach (glob($folder . '/*') ?: [] as $file) unlink($file);
    if (is_dir($folder)) rmdir($folder);
}