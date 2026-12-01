<?php

use App\Libraries\PrintingReportService as Report;
use App\Libraries\PrintingPaymentService as Payment;
use App\Models\PrintingReportModel;
use CodeIgniter\Shield\Entities\User;

$_SERVER['CI_ENVIRONMENT'] = 'testing';
ob_start();
require dirname(__DIR__, 2) . '/vendor/codeigniter4/framework/system/Test/bootstrap.php';
require dirname(__DIR__) . '/_support/PrintingMigrationTarget.php';
set_exception_handler(static function (Throwable $e): void { fwrite(STDERR, (string) $e); exit(1); });
$db = PrintingMigrationTarget::connect('portal_ma_test');
$settings = new \CodeIgniter\Settings\Config\Settings(); $settings->handlers = [];
\Config\Services::injectMock('settings', new \CodeIgniter\Settings\Settings($settings));
$actor = static function (int $id, string $group): User {
    $user = new User(['id' => $id]); $user->setGroupsCache([$group]); $user->setPermissionsCache([]); return $user;
};
if (($argv[1] ?? '') === 'worker') {
    try {
        (new Payment($db))->receive(['nota_id' => $argv[3], 'tgl_bayar' => $argv[4], 'shift' => 2, 'metode_bayar' => 0, 'uang_terima' => 10], $actor((int) $argv[2], 'cs'), null);
        echo 'accepted';
    } catch (DomainException $e) { echo $e->getMessage(); }
    exit;
}
class ReportFaultConnection extends \CodeIgniter\Database\MySQLi\Connection {
    public bool $failLog = false;
    public function transCommit(): bool { return false; }
}
class ReportFaultResult extends \CodeIgniter\Database\MySQLi\Result {}
class ReportFaultBuilder extends \CodeIgniter\Database\MySQLi\Builder {
    public function insert($set = null, ?bool $escape = null) {
        if ($this->db->failLog && $this->getTable() === 'dp_laporan_log') return false;
        return parent::insert($set, $escape);
    }
}
$count = 0;
$check = static function (bool $ok, string $label) use (&$count): void {
    if (!$ok) throw new RuntimeException('FAIL ' . $label);
    ++$count; echo "PASS $label\n";
};
$reject = static function (callable $fn, string $text) use ($check): void {
    try { $fn(); } catch (Exception $e) { $check(str_contains($e->getMessage(), $text), $text); return; }
    throw new LogicException('Unexpected success: ' . $text);
};
$day = '1004-01-09';
$tag = 'r' . bin2hex(random_bytes(4));
if ($db->table('dp_laporan')->where('tanggal', $day)->countAllResults()) throw new RuntimeException('Reserved report date occupied.');
$db->table('users')->insert(['username' => $tag, 'active' => 1]); $userId = (int) $db->insertID();
$db->table('konsumen_tipe')->insert(['nama' => $tag]); $type = (int) $db->insertID();
$db->table('konsumen')->insert(['nama' => $tag, 'konsumen_tipe_id' => $type]); $consumer = (int) $db->insertID();
$db->table('dp_nota')->insert(['no_nota' => $tag, 'konsumen_id' => $consumer, 'tgl_nota' => $day, 'total' => 1000]); $nota = (int) $db->insertID();
$cs = $actor($userId, 'cs'); $finance = $actor($userId, 'admin_keuangan'); $management = $actor($userId, 'manajemen');
$service = new Report($db); $model = new PrintingReportModel($db);
$header = static fn (int $id) => $db->table('dp_laporan')->where('id', $id)->get()->getRowArray();
$apply = static fn (int $id, string $action, array $data, User $user) => $service->apply($id, $action, $data + ['revision' => $model->currentRevision($header($id))], $user);
try {
    (new Payment($db))->receive(['nota_id' => $nota, 'tgl_bayar' => $day, 'shift' => 2, 'metode_bayar' => 0, 'uang_terima' => 100], $cs, null);
    $id = (int) $db->table('dp_laporan')->where(['tanggal' => $day, 'shift' => 2])->get()->getRow()->id;
    foreach ([10, 15] as $amount) $db->table('dp_nota_refund')->insert(['nota_id' => $nota, 'laporan_id' => $id,
        'tgl_refund' => $day, 'shift' => 2, 'metode_refund' => 0, 'nominal' => $amount, 'status_setor' => 0, 'alasan' => 'fixture', 'user_id' => $userId]);
    $check(count($model->details($id)) === 1 && count($model->refunds($id)) === 2 && (string) $model->gross($id)[0]['total'] === '100'
        && (string) $header($id)['tunai'] === '75' && (string) $header($id)['pendapatan'] === '75', 'refund separate, net deducted exactly once');
    $reject(fn () => $service->apply($id, 'tahu', [], $management), 'Aksi tidak tersedia');
    $reject(fn () => $service->apply($id, 'serah', [], $finance), 'tidak diizinkan');
    $reject(fn () => $apply($id, 'serah', ['nominal_setor_aktual' => '80'], $cs), 'Alasan wajib');
    $long = str_repeat('é', 255);
    $apply($id, 'serah', ['nominal_setor_aktual' => '9007199254740993', 'alasan' => $long], $cs);
    $apply($id, 'tahu', [], $management);
    $reject(fn () => $service->apply($id, 'tahu', [], $management), 'Aksi tidak tersedia');
    $check((int) $header($id)['status'] === 1 && (string) $header($id)['selisih_setor'] === '9007199254740918', 'H17 preserves status and BIGINT difference is exact');
    $apply($id, 'buka', ['alasan' => $long], $finance);
    $old = array_column($model->logs($id)->get()->getResultArray(), 'catatan', 'aksi');
    $row = $header($id);
    $check($old['lama_alasan_selisih'] === $long && $old['buka'] === $long && $old['lama_nominal_setor_aktual'] === '9007199254740993'
        && $old['lama_diketahui_at'] !== null && (int) $row['status'] === 0 && $row['nominal_setor_aktual'] === null && $row['user_tahu'] === null, 'H18 from handed over preserves complete old metadata and resets');
    $apply($id, 'serah', ['nominal_setor_aktual' => '75'], $cs);
    $apply($id, 'terima', [], $finance);
    $check((int) $header($id)['status'] === 2 && $header($id)['diketahui_at'] === null, 'H16 does not require H17');
    $apply($id, 'tahu', [], $management);
    $reject(fn () => $apply($id, 'buka', [], $finance), 'Alasan wajib');
    $params = array_replace(config('Database')->default, ['hostname' => getenv('PORTAL_TEST_DB_HOST') ?: '127.0.0.1', 'username' => getenv('PORTAL_TEST_DB_USER') ?: 'root',
        'password' => getenv('PORTAL_TEST_DB_PASSWORD') ?: '', 'database' => 'portal_ma_test', 'DBPrefix' => '', 'strictOn' => true, 'pConnect' => false]);
    foreach ([true, false] as $failLog) {
        $fault = new ReportFaultConnection($params); $fault->failLog = $failLog;
        PrintingMigrationTarget::verify($fault, 'portal_ma_test');
        $before = $model->logs($id)->countAllResults();
        $revision = $model->currentRevision($header($id));
        $reject(fn () => (new Report($fault))->apply($id, 'buka', ['alasan' => 'fault', 'revision' => $revision], $finance), $failLog ? 'Penyimpanan log' : 'Commit laporan');
        $fault->close();
        $check($model->logs($id)->countAllResults() === $before && (int) $header($id)['status'] === 2, 'fault leaves status and log unchanged');
    }
    $apply($id, 'buka', ['alasan' => 'koreksi'], $finance);
    $check($header($id)['terkunci_at'] === null && $header($id)['user_terima'] === null, 'H18 from locked resets acceptance');
    $db->query('SET @portal_ma_import_legacy=1');
    try { $db->table('dp_laporan')->insert(['tanggal' => $day, 'shift' => 0, 'is_legacy' => 1, 'status' => 2]); $legacy = (int) $db->insertID(); }
    finally { $db->query('SET @portal_ma_import_legacy=0'); }
    $reject(fn () => $service->apply($legacy, 'buka', ['alasan' => 'uji'], $finance), 'Aksi tidak tersedia');
    (new Payment($db))->receive(['nota_id' => $nota, 'tgl_bayar' => $day, 'shift' => 1, 'metode_bayar' => 0, 'uang_terima' => 100], $cs, null);
    $db->table('dp_nota_refund')->insert(['nota_id' => $nota, 'laporan_id' => $id, 'tgl_refund' => $day, 'shift' => 2,
        'metode_refund' => 0, 'nominal' => 100, 'status_setor' => 0, 'alasan' => 'fixture negatif', 'user_id' => $userId]);
    $reject(fn () => $apply($id, 'serah', ['nominal_setor_aktual' => '0'], $cs), 'rekonsiliasi kas');
    $db->table('dp_nota_refund')->where('nominal', 100)->where('laporan_id', $id)->delete();
    // Hold just the report row on a separate connection while a payment competes for it.
    foreach (['serah', 'terima'] as $action) {
        $revision = $model->currentRevision($header($id));
        $lock = PrintingMigrationTarget::connect('portal_ma_test');
        $lock->transBegin(); $lock->query('SELECT id FROM dp_laporan WHERE id=? FOR UPDATE', [$id]);
        $proc = proc_open([PHP_BINARY, __FILE__, 'worker', (string) $userId, (string) $nota, $day], [STDIN, ['pipe', 'w'], STDERR], $pipes);
        try {
            usleep(250000);
            (new Report($lock))->apply($id, $action, ['nominal_setor_aktual' => '75', 'revision' => $revision], $action === 'serah' ? $cs : $finance);
            if (!$lock->transCommit()) throw new RuntimeException('Race fixture commit failed.');
            $msg = stream_get_contents($pipes[1]); fclose($pipes[1]);
            $check(proc_close($proc) === 0 && str_contains($msg, 'Laporan tujuan tidak terbuka') && count($model->details($id)) === 1, 'payment cannot append after ' . $action);
        } finally { $lock->close(); if (is_resource($proc)) proc_terminate($proc); }
    }
} finally {
    $db->table('dp_nota_refund')->where('nota_id', $nota)->delete();
    $db->table('dp_laporan_isi')->where('nota_id', $nota)->delete();
    $db->table('dp_nota_bayar')->where('nota_id', $nota)->delete();
    $db->table('dp_laporan')->where('tanggal', $day)->delete();
    $db->table('dp_nota')->where('id', $nota)->delete();
    $db->table('konsumen')->where('id', $consumer)->delete();
    $db->table('konsumen_tipe')->where('id', $type)->delete();
    $db->table('users')->where('id', $userId)->delete();
}
echo "SUCCESS: $count report assertions\n";