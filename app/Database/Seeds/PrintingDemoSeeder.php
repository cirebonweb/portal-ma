<?php

namespace App\Database\Seeds;

use App\Libraries\PrintingNotaChanges;
use App\Libraries\PrintingNotaService;
use App\Libraries\PrintingOfferService;
use App\Libraries\PrintingPaymentService;
use App\Libraries\PrintingPickupService;
use App\Libraries\PrintingReportService;
use App\Models\PrintingReportModel;
use CodeIgniter\Database\Seeder;
use CodeIgniter\Shield\Entities\User;

/** Dummy 2026 only. Do not replay into a populated transaction database. */
class PrintingDemoSeeder extends Seeder
{
    public function run()
    {
        $target = $this->db->query('SELECT DATABASE() AS nama')->getRow()->nama;
        if (ENVIRONMENT !== 'development' || $target !== 'portal_ma_test' || getenv('PORTAL_SEED_PRINTING_DEMO') !== $target) {
            throw new \RuntimeException('Seeder demo memerlukan development, target portal_ma_test dan opt-in eksplisit.');
        }
        $today = date('Y-m-d');
        if (!str_starts_with($today, '2026-')) throw new \RuntimeException('Fixture konversi/refund memerlukan tanggal aplikasi tahun 2026.');
        foreach (['dp_nota','dp_penawaran','dp_laporan'] as $table) {
            if ($this->db->table($table)->countAllResults() !== 0) throw new \RuntimeException('Seeder demo memerlukan transaksi kosong; tidak ada data yang dihapus.');
        }
        $password = getenv('PORTAL_PRINTING_DEMO_PASSWORD');
        if (!is_string($password) || strlen($password) < 16) throw new \RuntimeException('Atur PORTAL_PRINTING_DEMO_PASSWORD minimal 16 karakter.');

        $this->call(PrintingMasterDevelopmentSeeder::class);
        $actors = [];
        $users = auth()->getProvider();
        foreach (['cs','supervisor','admin_keuangan','operator','manajemen'] as $group) {
            $name = 'demo9i_' . $group;
            $user = $users->findByCredentials(['email' => "$name@example.test"]);
            if ($user === null) {
                if (!$users->save(new User(['username' => $name, 'email' => "$name@example.test", 'password' => $password, 'active' => 1]))) {
                    throw new \RuntimeException('Akun dummy gagal dibuat.');
                }
                $user = $users->findById($users->getInsertID());
                $user->addGroup($group);
                if (!$this->db->table('user_profil')->insert(['user_id' => $user->id, 'dibuat' => date('Y-m-d H:i:s'), 'dirubah' => date('Y-m-d H:i:s')])) {
                    throw new \RuntimeException('Profil dummy gagal dibuat.');
                }
            }
            if (!$user->active || $user->username !== $name || $user->getGroups() !== [$group]) throw new \RuntimeException('Identitas dummy tidak cocok.');
            $actors[$group] = $user;
        }
        $consumer = $this->db->table('konsumen')->where('nama', 'DEV Sampel Retail')->get()->getRow()->id;
        $product = $this->db->table('dp_produk')->where('nama', 'DEV X-Banner Paket')->get()->getRow()->id;
        $service = $this->db->table('dp_produk')->where('nama', 'DEV Jasa Desain')->get()->getRow()->id;
        $cs = $actors['cs']; $supervisor = $actors['supervisor']; $finance = $actors['admin_keuangan'];
        $nota = new PrintingNotaService($this->db);
        $changes = new PrintingNotaChanges($this->db);
        $payload = static fn ($productId, $theme, $qty) => ['tgl_nota' => $today, 'konsumen_id' => $consumer, 'diskon_mode' => 'nominal', 'diskon' => '0',
            'items' => [['produk_id' => $productId, 'tema' => $theme, 'qty' => $qty]]];
        $create = static function (array $data) use ($nota, $cs): int {
            return $nota->create($data, $cs, PrintingNotaService::fingerprint($nota->calculate($data, $cs)))['id'];
        };
        $create($payload($service, 'Demo 9I — desain belum bayar', '1'));
        $partial = $create($payload($product, 'Demo 9I — banner diambil sebagian', '5'));
        $cancelled = $create($payload($service, 'Demo 9I — pesanan batal', '1'));
        $changes->cancel($cancelled, $changes->snapshot($cancelled)['revision'], 'Skenario pembatalan demo', $cs);

        $offer = new PrintingOfferService($this->db);
        $order = $payload($product, 'Demo 9I — Penawaran, perubahan dan refund', '2');
        $order['diskon'] = '5000';
        $order['berlaku_sampai'] = '2026-12-31';
        $quote = $offer->save(null, $order, $finance, $offer->preview(null, $order, $finance)['hash']);
        if ($offer->requiresH07($offer->state($quote))) {
            $offer->validateDiscount($quote, ['revision' => $offer->state($quote)['revision'], 'konfirmasi_h07' => '1'], $supervisor);
        }
        $offer->decide($quote, ['revision' => $offer->state($quote)['revision']], $finance, true);
        $converted = $offer->convert($quote, ['revision' => $offer->state($quote)['revision']], $finance)['id'];

        $payment = new PrintingPaymentService($this->db);
        $pay = static function (int $id, int $shift, int $method, int $amount) use ($payment, $today, $cs): void {
            $proof = null;
            if ($method !== 0) {
                $image = imagecreatetruecolor(120, 28);
                imagestring($image, 3, 4, 6, 'BUKTI DUMMY 9I', imagecolorallocate($image, 255, 255, 255));
                $proof = ['image' => $image, 'extension' => 'png'];
            }
            $payment->receive(['nota_id' => $id, 'tgl_bayar' => $today, 'shift' => $shift, 'metode_bayar' => $method, 'uang_terima' => $amount], $cs, $proof);
        };
        $pay($partial, 2, 1, 30000);
        $pay($partial, 2, 2, 20000);
        $pay($converted, 1, 0, 100000);
        $report1 = $this->db->table('dp_laporan')->where(['tanggal' => $today, 'shift' => 1])->get()->getRowArray();
        $old = $changes->snapshot($converted);
        $edit = ['revision' => $old['revision'], 'items' => [['id' => $old['items'][0]['id'], 'qty' => '1']], 'ubah_diskon' => '1', 'diskon_mode' => 'nominal', 'diskon' => '0',
            'refund' => ['aktual' => '1', 'nominal' => '22000', 'metode' => '0', 'laporan_id' => $report1['id'], 'alasan' => 'Qty diperkecil pada demo']];
        $preview = $changes->preview($converted, $edit, $cs);
        $changes->save(id: $converted, payload: $edit, actor: $cs, preview: PrintingNotaService::fingerprint($preview));

        $pickup = new PrintingPickupService($this->db);
        $item = $pickup->state($partial)['items'][0]['id'];
        foreach (['3','4'] as $status) $pickup->production($partial, $item, $status, $supervisor);
        $take = static fn ($name, $qty) => ['revision' => $pickup->state($partial)['revision'], 'nama_pengambil' => $name, 'tgl_pengambilan' => $today, 'qty' => [$item => $qty]];
        $pickup->record($partial, $take('Pengambil Demo SPB', '2'), $actors['operator'], true);
        $void = $pickup->manual($partial, $take('Pengambil Demo Batal', '1'), $actors['operator']);
        $pickup->correct($partial, $void, ['revision' => $pickup->state($partial)['revision'], 'alasan' => 'Koreksi pengambilan demo'], $supervisor, true);

        $reports = new PrintingReportService($this->db);
        $model = new PrintingReportModel($this->db);
        foreach (['serah' => $cs, 'terima' => $finance, 'tahu' => $actors['manajemen']] as $action => $actor) {
            $row = $model->headers()->where('l.id', $report1['id'])->get()->getRowArray();
            $reports->apply((int) $row['id'], $action, ['revision' => $model->currentRevision($row), 'nominal_setor_aktual' => (string) $row['nominal_setor_otomatis']], $actor);
        }
        echo 'Akun allowlist development: ' . implode(',', array_map(static fn ($u) => $u->id, $actors)) . PHP_EOL;
    }
}