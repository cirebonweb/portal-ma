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
        $db->table('dp_laporan_isi')->whereIn('nota_id',$notaIds)->delete();
        $db->table('dp_nota_bayar')->whereIn('nota_id',$notaIds)->delete();
        $db->table('dp_nota')->whereIn('id',$notaIds)->delete();
    }
    $db->table('dp_laporan')->whereIn('tanggal',$dates)->delete();
    $db->table('konsumen')->where('id',$consumer)->delete(); $db->table('konsumen_tipe')->where('id',$type)->delete(); $db->table('users')->where('id',$userId)->delete();
    foreach (glob($folder . '/*') ?: [] as $file) unlink($file);
    if (is_dir($folder)) rmdir($folder);
}