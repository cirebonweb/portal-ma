<?php

namespace App\Controllers\Printing;

use App\Controllers\BaseController;
use App\Libraries\PrintingNotaCalculator;
use App\Libraries\PrintingNotaService;
use App\Libraries\PrintingPaymentProof;
use App\Libraries\PrintingPaymentService;
use App\Libraries\PrintingPaymentCorrection;
use App\Models\PrintingPaymentModel;
use Cirebonweb\Libraries\TabelLibrari;
use CodeIgniter\Exceptions\PageNotFoundException;

class Pembayaran extends BaseController
{
    protected $modelClass = PrintingPaymentModel::class;

    public function index(): string
    {
        return view('printing/pembayaran/index', ['pageTitle' => 'Riwayat Pembayaran']);
    }

    public function tabel()
    {
        if (($response = $this->ajax()) !== null) return $response;
        $builder = $this->model->history();
        try {
            PrintingNotaCalculator::integer($this->request->getPost('length') ?? '10', 100, 'Panjang halaman', 1);
            PrintingNotaCalculator::integer($this->request->getPost('start') ?? '0', 2147483647, 'Posisi halaman');
            foreach (['metode_bayar' => 2, 'shift' => 2, 'status_bayar' => 2] as $field => $max) {
                $value = $this->request->getPost($field);
                if ($value !== null && $value !== '') $builder->where(($field === 'status_bayar' ? 'l.' : 'b.') . $field, PrintingNotaCalculator::integer($value, $max, $field));
            }
            foreach (['awal' => '>=', 'akhir' => '<='] as $field => $op) {
                $date = $this->request->getPost($field);
                if ($date === null || $date === '') continue;
                if (!is_string($date) || !PrintingNotaService::validDate($date)) throw new \DomainException('Filter tanggal tidak valid.');
                $builder->where('b.tgl_bayar ' . $op, $date);
            }
            $search = $this->request->getPost('search');
            $term = is_array($search) ? ($search['value'] ?? '') : '';
            if (!is_string($term) || mb_strlen($term) > 100) throw new \DomainException('Pencarian tidak valid.');
        } catch (\DomainException $e) { return $this->json(false, $e->getMessage(), null, 400); }
        $total = (clone $builder)->countAllResults();
        if ($term !== '') $builder->groupStart()->like('n.no_nota', $term)->orLike('k.nama', $term)->orLike('u.username', $term)->groupEnd();
        $canPay = (new \App\Libraries\PrintingAccess())->allows('printing.h08', auth()->user());
        $canCorrect = (new \App\Libraries\PrintingAccess())->allows('printing.h09', auth()->user());
        $table = new TabelLibrari($builder, $this->request);
        $table->setOrderable(['n.no_nota','k.nama','b.tgl_bayar','b.shift','b.urutan','b.metode_bayar','b.uang_terima','b.uang_kembali','b.uang_bayar','l.status_bayar','u.username','b.created_at']);
        $table->setDefaultOrder(['b.tgl_bayar'=>'desc','b.id'=>'desc']);
        $table->setRowCallback(static fn ($r) => [
            $canPay ? '<a href="' . site_url('printing/pembayaran/nota/' . $r->nota_id) . '">' . esc($r->no_nota) . '</a>' : esc($r->no_nota),
            esc($r->konsumen), esc($r->tgl_bayar), $r->shift ?: 'Legacy', $r->urutan ?? '—', PrintingPaymentService::METHODS[$r->metode_bayar] ?? '—',
            $r->uang_terima, $r->uang_kembali, $r->uang_bayar, Nota::STATUS_NOTA[$r->status_bayar] ?? '—', esc($r->petugas ?? '—'), esc($r->created_at ?? '—'),
            ($r->has_proof && !$r->is_legacy ? '<a href="' . site_url('printing/pembayaran/bukti/' . $r->id) . '">Unduh</a>' : '—')
                . ($canCorrect && !$r->is_legacy ? ' · <a href="' . site_url('printing/pembayaran/koreksi/' . $r->id) . '">Koreksi</a>' : ''),
        ]);
        $result = $table->getResult(); $result['recordsTotal'] = $total;
        return $this->response->setJSON($result);
    }

    public function lookup()
    {
        $number = $this->request->getGet('no_nota');
        if (!is_string($number) || trim($number) === '' || mb_strlen($number) > 10) throw PageNotFoundException::forPageNotFound();
        $id = $this->db->table('dp_nota')->select('id')->where('no_nota', trim($number))->get()->getRow()->id ?? null;
        if ($id === null) throw PageNotFoundException::forPageNotFound('Nota tidak ditemukan.');
        return redirect()->to(site_url('printing/pembayaran/nota/' . $id));
    }

    public function form(int $id): string
    {
        $nota = $this->db->table('dp_nota')->select('id,no_nota,total,bayar,sisa,kelebihan_bayar,status_nota')->where('id', $id)->get()->getRowArray();
        if (!$nota) throw PageNotFoundException::forPageNotFound('Nota tidak ditemukan.');
        $token = bin2hex(random_bytes(32));
        $tokens = $this->session->get('printing_payment_tokens') ?? [];
        $tokens[$token] = ['created' => time(), 'nota_id' => $id];
        $this->session->set('printing_payment_tokens', array_slice($tokens, -20, null, true));
        return view('printing/pembayaran/form', ['pageTitle' => 'Pembayaran Nota', 'nota' => $nota, 'token' => $token]);
    }

    public function simpan()
    {
        if (($response = $this->ajax()) !== null) return $response;
        $token = $this->request->getPost('submit_token');
        $tokens = $this->session->get('printing_payment_tokens') ?? [];
        if (!is_string($token) || !isset($tokens[$token]) || time() - $tokens[$token]['created'] > 28800) return $this->json(false, 'Token tidak valid atau kedaluwarsa; buka form baru.');
        try {
            $data = PrintingPaymentService::input($this->request->getPost());
            if ($data['nota_id'] !== $tokens[$token]['nota_id']) throw new \DomainException('Token tidak cocok dengan nota.');
            $storage = new PrintingPaymentProof();
            $proof = $storage->inspect($this->request->getFile('bukti_bayar'), $data['metode_bayar']);
            $fingerprint = hash('sha256', json_encode([$data, $proof['hash'] ?? null], JSON_THROW_ON_ERROR));
            if (isset($tokens[$token]['result'])) {
                if (!hash_equals($tokens[$token]['hash'], $fingerprint)) throw new \DomainException('Token sudah dipakai untuk pembayaran berbeda.');
                return $this->json(true, 'Pembayaran sudah disimpan.', $tokens[$token]['result']);
            }
            $result = (new PrintingPaymentService($this->db, $storage))->receive($data, auth()->user(), $proof);
            $tokens[$token] += ['hash' => $fingerprint, 'result' => $result];
            $this->session->set('printing_payment_tokens', $tokens);
            return $this->json(true, $result['selisih_transfer_di_luar'] ? 'Pembayaran disimpan sejumlah tagihan. Selisih Transfer ditangani di luar aplikasi.' : 'Pembayaran disimpan.', $result);
        } catch (\DomainException $e) { return $this->json(false, $e->getMessage()); }
        catch (\RuntimeException $e) {
            log_message('error', 'Simpan pembayaran: ' . $e->getMessage());
            return $this->json(false, 'Pembayaran tidak berhasil. Muat ulang dan periksa riwayat sebelum mencoba lagi.');
        }
    }

    public function bukti(int $id)
    {
        $row = $this->db->table('dp_nota_bayar')->select('bukti_bayar')->where(['id' => $id, 'is_legacy' => 0])->get()->getRow();
        return $this->download($row->bukti_bayar ?? null, $id);
    }

    public function koreksi(int $id): string
    {
        $payment = $this->db->table('dp_nota_bayar')->where(['id' => $id, 'is_legacy' => 0])->get()->getRowArray();
        $entry = $this->db->table('dp_laporan_isi')->where(['nota_bayar_id' => $id, 'is_legacy' => 0])->get()->getRowArray();
        if (!$payment || !$entry) throw PageNotFoundException::forPageNotFound();
        return view('printing/pembayaran/koreksi', ['pageTitle' => 'Koreksi Pembayaran', 'payment' => $payment, 'entry' => $entry,
            'revision' => (new PrintingPaymentCorrection($this->db))->currentRevision($payment)]);
    }

    public function simpanKoreksi(int $id)
    {
        if (($response = $this->ajax()) !== null) return $response;
        $actor = auth()->user();
        if ($actor === null) return $this->json(false, 'Sesi tidak tersedia.', null, 403);
        $storage = new PrintingPaymentProof();
        try {
            $action = $this->request->getPost('aksi');
            if (!is_string($action)) throw new \DomainException('Aksi tidak valid.');
            $nota = PrintingNotaCalculator::integer($this->request->getPost('nota_id'), 4294967295, 'Nota', 1);
            $report = PrintingNotaCalculator::integer($this->request->getPost('laporan_id'), 4294967295, 'Laporan', 1);
            $method = $action === 'metode' ? PrintingNotaCalculator::integer($this->request->getPost('metode_bayar'), 2, 'Metode') : null;
            $proof = $storage->inspect($this->request->getFile('bukti_bayar'), $method ?? 0);
            (new PrintingPaymentCorrection($this->db, $storage))->correct($nota, $id, $report, $action, $this->request->getPost('revision'),
                $this->request->getPost('alasan'), $method, $proof, $actor);
            return $this->json(true, 'Koreksi disimpan.', ['url' => site_url('printing/pembayaran')]);
        } catch (\DomainException $e) { return $this->json(false, $e->getMessage(), null, 422); }
        catch (\RuntimeException $e) {
            log_message('error', 'Koreksi pembayaran {id}: {error}', ['id' => $id, 'error' => $e->getMessage()]);
            return $this->json(false, 'Hasil simpan tidak dikonfirmasi. Periksa riwayat sebelum mencoba kembali.', null, 500);
        }
    }

    public function buktiArsip(int $id)
    {
        $row = $this->db->table('dp_laporan_log')->select('aksi,catatan')->where('id', $id)->get()->getRow();
        if (!$row || !preg_match('/\Abayar_(?:metode|hapus):[0-9]+\z/', $row->aksi)) throw PageNotFoundException::forPageNotFound();
        return $this->download(json_decode($row->catatan, true, 8, JSON_THROW_ON_ERROR)['bukti'] ?? null, $id);
    }

    private function download(?string $key, int $id)
    {
        $path = $key === null ? null : (new PrintingPaymentProof())->path($key);
        if ($path === null) throw PageNotFoundException::forPageNotFound('Bukti tidak ditemukan.');
        return $this->response->download($path, null, true)->setFileName('bukti-' . $id . '.' . pathinfo($path, PATHINFO_EXTENSION))
            ->setHeader('X-Content-Type-Options', 'nosniff')->setHeader('Cache-Control', 'private, no-store, max-age=0');
    }
}