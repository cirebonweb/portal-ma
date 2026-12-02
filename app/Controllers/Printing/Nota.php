<?php

namespace App\Controllers\Printing;

use App\Controllers\BaseController;
use App\Libraries\PrintingAccess;
use App\Libraries\PrintingNotaService;
use App\Libraries\PrintingReadSnapshot;
use App\Models\NotaModel;
use Cirebonweb\Libraries\TabelLibrari;

/** Tidak memakai mutasi CRUD generik untuk transaksi resmi. */
class Nota extends BaseController
{
    protected $modelClass = NotaModel::class;
    public const STATUS_NOTA = ['Belum Bayar', 'Belum Lunas', 'Lunas', 'Batal'];
    public const STATUS_BARANG = ['Belum Diambil', 'Sudah Diambil', 'Diambil Sebagian'];

    public function index(): string
    {
        return view('printing/nota/index', ['pageTitle' => 'Nota Digital Printing']);
    }

    public function tabel()
    {
        if (($res = $this->ajax()) !== null) return $res;
        $builder = $this->model->tabel();
        $length = $this->request->getPost('length') ?? '10';
        $start = $this->request->getPost('start') ?? '0';
        if (!is_scalar($length) || !is_scalar($start) || !ctype_digit((string) $length) || !ctype_digit((string) $start)
            || (int) $length < 1 || (int) $length > 100 || (int) $start > 2147483647) return $this->json(false, 'Pagination maksimal 100 baris per request.', null, 400);
        foreach (['nota' => [0, 1, 2, 3], 'barang' => [0, 1, 2]] as $key => $values) {
            $value = $this->request->getPost('filter_' . $key);
            if ($value !== null && $value !== '') {
                if (!is_string($value) || !in_array($value, array_map('strval', $values), true)) return $this->json(false, 'Filter status tidak valid.', null, 400);
                $builder->where('a.status_' . $key, $value);
            }
        }
        foreach (['awal' => '>=', 'akhir' => '<='] as $key => $operator) {
            $value = $this->request->getPost('tanggal_' . $key);
            if ($value !== null && $value !== '') {
                if (!is_string($value) || !PrintingNotaService::validDate($value)) return $this->json(false, 'Filter tanggal tidak valid.', null, 400);
                $builder->where('a.tgl_nota ' . $operator, $value);
            }
        }
        // EXISTS mencari tema tanpa join item yang menggandakan header dan jumlah records.
        $totalBuilder = clone $builder;
        $recordsTotal = $totalBuilder->countAllResults();
        $search = $this->request->getPost('search');
        $keyword = is_array($search) ? ($search['value'] ?? '') : '';
        if (!is_string($keyword) || mb_strlen($keyword) > 255) return $this->json(false, 'Pencarian tidak valid.', null, 400);
        if ($keyword !== '') {
            $like = $this->db->escape('%' . $this->db->escapeLikeString($keyword) . '%');
            $builder->groupStart()->like('a.no_nota', $keyword)->orLike('b.nama', $keyword)
                ->orWhere("EXISTS (SELECT 1 FROM dp_nota_isi ni WHERE ni.nota_id=a.id AND ni.tema LIKE $like ESCAPE '!')", null, false)->groupEnd();
        }
        $table = new TabelLibrari($builder, $this->request);
        $table->setOrderable(['a.no_nota', 'a.tgl_nota', 'b.nama', 'a.subtotal', 'a.diskon_efektif', 'a.total', 'a.bayar', 'a.sisa', 'a.kelebihan_bayar', 'a.status_nota', 'a.status_barang']);
        $table->setDefaultOrder(['a.id' => 'desc']);
        $table->setRowCallback(static fn ($r) => [
            '<a href="' . site_url('printing/nota/detail/' . $r->id) . '">' . esc($r->no_nota) . '</a>', esc($r->tgl_nota), esc($r->konsumen ?? ''),
            $r->subtotal, $r->diskon_efektif, $r->total, $r->bayar, $r->sisa, $r->kelebihan_bayar,
            self::STATUS_NOTA[$r->status_nota] ?? 'Legacy', self::STATUS_BARANG[$r->status_barang] ?? 'Legacy',
        ]);
        $result = $table->getResult();
        $result['recordsTotal'] = $recordsTotal;
        return $this->response->setJSON($result);
    }

    public function detail(int $id)
    {
        $data = $this->model->detail($id, (new PrintingAccess())->allows('printing.h19', auth()->user()));
        if ($data === null) throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Nota tidak ditemukan.');
        $canReadPayments = aksesModul('printing.pembayaran');
        $history = (new \App\Models\PrintingPaymentModel($this->db))->history()->where('b.nota_id', $id)->orderBy('b.urutan', 'desc')->orderBy('b.id', 'desc')->get()->getResultArray();
        $canPay = $canReadPayments && (new PrintingAccess())->allows('printing.h08', auth()->user())
            && \App\Libraries\PrintingPaymentService::payable($data['header']);
        return view('printing/nota/detail', $data + ['pageTitle' => 'Nota ' . $data['header']['no_nota'], 'paymentHistory' => $history, 'canPay' => $canPay, 'canReadPayments' => $canReadPayments]);
    }

    public function baru(): string
    {
        $token = bin2hex(random_bytes(32));
        $tokens = $this->session->get('printing_nota_tokens') ?? [];
        $tokens[$token] = ['created' => time()];
        $this->session->set('printing_nota_tokens', array_slice($tokens, -20, null, true));
        return view('printing/nota/form', ['pageTitle' => 'Buat Nota', 'submitToken' => $token,
            'canH07' => (new PrintingAccess())->allows('printing.h07', auth()->user())]);
    }

    public function cetak(int $id): string
    {
        $payments = aksesModul('printing.pembayaran') && $this->request->getGet('pembayaran') === '1';
        $pickup = aksesModul('printing.pengambilan') && $this->request->getGet('pengambilan') === '1';
        $data = PrintingReadSnapshot::read($this->db, function () use ($id, $payments, $pickup): array {
            $nota = $this->model->detail($id, false) ?? throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
            return $nota + ['payments' => $payments ? $this->db->table('dp_nota_bayar')->select('urutan,tgl_bayar,metode_bayar,uang_bayar,is_legacy')
                ->where('nota_id', $id)->orderBy('urutan')->get()->getResultArray() : null,
                'refunds' => $payments ? $this->db->table('dp_nota_refund')->select('tgl_refund,metode_refund,nominal')->where('nota_id', $id)->orderBy('id')->get()->getResultArray() : [],
                'pickups' => $pickup ? $this->db->table('dp_pengambilan p')->select('p.no_spb,p.tgl_pengambilan,p.nama_pengambil,i.kode,d.qty')
                    ->join('dp_pengambilan_isi d', 'd.pengambilan_id=p.id')->join('dp_nota_isi i', 'i.id=d.nota_isi_id AND i.nota_id=p.nota_id')
                    ->where('p.nota_id', $id)->where('p.batal_at', null)->orderBy('p.id')->orderBy('i.urutan_item')->get()->getResultArray() : null];
        });
        return view('printing/nota/cetak', $data + ['canPrintPayments' => aksesModul('printing.pembayaran'), 'canPrintPickup' => aksesModul('printing.pengambilan'),
            'title' => 'Nota ' . $data['header']['no_nota'], 'back' => site_url('printing/nota/detail/' . $id), 'landscape' => false]);
    }

    private function payload(): array
    {
        $raw = $this->request->getPost('payload');
        if (!is_string($raw) || strlen($raw) > 2000000) throw new \DomainException('Payload nota tidak valid.');
        try { $data = json_decode($raw, true, 32, JSON_THROW_ON_ERROR); }
        catch (\JsonException $e) { throw new \DomainException('JSON nota tidak valid.', 0, $e); }
        if (!is_array($data)) throw new \DomainException('Payload nota tidak valid.');
        return $data;
    }

    public function kalkulasi()
    {
        if (($res = $this->ajax()) !== null) return $res;
        try {
            $data = (new PrintingNotaService($this->db))->calculate($this->payload(), auth()->user());
            $token = $this->request->getPost('submit_token');
            $tokens = $this->session->get('printing_nota_tokens') ?? [];
            if (is_string($token) && isset($tokens[$token]) && !isset($tokens[$token]['result'])) {
                $tokens[$token]['preview'] = PrintingNotaService::fingerprint($data);
                $this->session->set('printing_nota_tokens', $tokens);
            }
            if (!(new PrintingAccess())->allows('printing.h19', auth()->user())) {
                foreach ($data['items'] as &$item) unset($item['hpp_satuan'], $item['hpp_total']);
                unset($item);
            }
            return $this->json(true, null, $data);
        } catch (\DomainException $e) { return $this->json(false, $e->getMessage()); }
    }

    public function simpan()
    {
        if (($res = $this->ajax()) !== null) return $res;
        $token = $this->request->getPost('submit_token');
        $tokens = $this->session->get('printing_nota_tokens') ?? [];
        if (!is_string($token) || !isset($tokens[$token])) return $this->json(false, 'Token simpan tidak valid; buka form baru.');
        try {
            $payload = $this->payload();
            $hash = hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR));
            if (isset($tokens[$token]['result'])) {
                if (!hash_equals($tokens[$token]['hash'], $hash)) return $this->json(false, 'Token sudah dipakai untuk transaksi berbeda.');
                return $this->json(true, 'Nota sudah disimpan.', $tokens[$token]['result']);
            }
            if (time() - $tokens[$token]['created'] > 28800) return $this->json(false, 'Form kedaluwarsa; buka form baru.');
            // Session lock tetap dipegang sampai hasil commit dicatat: request paralel token sama terserialisasi.
            $result = (new PrintingNotaService($this->db))->create($payload, auth()->user(), $tokens[$token]['preview'] ?? null);
            $tokens[$token] += ['hash' => $hash, 'result' => $result];
            $this->session->set('printing_nota_tokens', $tokens);
            return $this->json(true, 'Nota resmi disimpan.', $result);
        } catch (\DomainException $e) { return $this->json(false, $e->getMessage()); }
        catch (\CodeIgniter\Database\Exceptions\DatabaseException|\RuntimeException $e) {
            log_message('error', 'Nota simpan: ' . $e->getMessage());
            return $this->json(false, 'Transaksi tidak berhasil. Muat ulang data dan coba lagi.');
        }
    }

}