<?php

namespace App\Controllers\Printing;

use App\Controllers\BaseController;
use App\Models\BahanJenisModel;
use Cirebonweb\Controllers\Traits\CrudTrait;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\HTTP\ResponseInterface;

class BahanJenis extends BaseController
{
    use CrudTrait { simpan as private simpanCrud; }

    protected $modelClass = BahanJenisModel::class;
    protected $searchable = ['kode', 'nama'];
    protected $orderable = ['id', 'kategori', 'kode', 'nama', 'gsm', 'rumus'];
    private array $machineIds = [];

    public function index(): string
    {
        return view('printing/bahan_jenis', ['pageTitle' => 'Jenis Bahan & Tipe Mesin']);
    }

    protected function filterTabel(BaseBuilder $builder): BaseBuilder
    {
        $kategori = $this->request->getPost('filter_kategori');
        if (in_array($kategori, ['0', '1'], true)) $builder->where('kategori', $kategori);
        $machine = $this->request->getPost('filter_mesin');
        if (is_string($machine) && ctype_digit($machine)) {
            $builder->whereIn('id', static fn (BaseBuilder $sub) => $sub->select('bahan_jenis_id')->from('dp_bahan_jenis_mesin_tipe')->where('mesin_tipe_id', $machine));
        }
        return $builder;
    }

    protected function dataTabel(\stdClass $row): array
    {
        return [$row->id, (int) $row->kategori === 0 ? 'Bahan produksi' : 'Material', esc($row->kode), esc($row->nama), $row->gsm,
            (int) $row->rumus === 0 ? 'Luas' : 'Qty', '<button class="btn btn-sm btn-dark" data-edit="' . $row->id . '">Edit</button> <button class="btn btn-sm btn-danger" data-delete="' . $row->id . '">Hapus</button>'];
    }

    protected function dataSimpan(): array
    {
        return $this->request->getPost(['id', 'kategori', 'kode', 'nama', 'gsm', 'rumus']);
    }

    public function simpan(): ResponseInterface
    {
        if (($res = $this->ajax()) !== null) return $res;
        $kategori = $this->request->getPost('kategori');
        $ids = $this->request->getPost('mesin_tipe_id') ?? [];
        if (! is_array($ids) || count($ids) > 100 || count(array_filter($ids, static fn ($id) => is_string($id) && ctype_digit($id) && (int) $id > 0)) !== count($ids)) {
            return $this->json(false, 'Daftar tipe mesin tidak valid.');
        }
        $this->machineIds = array_values(array_unique($ids));
        if (! in_array($kategori, ['0', '1'], true) || ($kategori === '0' && $ids === []) || ($kategori === '1' && $ids !== [])) {
            return $this->json(false, 'Bahan produksi wajib memiliki tipe mesin; material tidak boleh terikat mesin.');
        }
        if ($ids !== [] && $this->db->table('mesin_tipe')->whereIn('id', $this->machineIds)->countAllResults() !== count($this->machineIds)) {
            return $this->json(false, 'Tipe mesin tidak ditemukan.');
        }
        $id = $this->request->getPost('id');
        if ($id !== null && $id !== '' && (! is_string($id) || ! ctype_digit($id) || (int) $id < 1)) return $this->json(false, 'ID tidak valid.');
        if (!$this->db->transBegin()) return $this->json(false, 'Transaksi jenis bahan tidak dapat dimulai.');
        $committed = false;
        try {
            if ($id) {
                $current = $this->db->query('SELECT * FROM dp_bahan_jenis WHERE id=? FOR UPDATE', [$id])->getRow();
                if (! $current) return $this->json(false, 'Jenis bahan tidak ditemukan.', null, 404);
                if ((int) $current->kategori !== (int) $kategori && $this->db->table('dp_produk')->groupStart()->where('bahan_jenis_id', $id)->orWhere('material_jenis_id', $id)->groupEnd()->countAllResults() > 0) {
                    return $this->json(false, 'Kategori bahan/material yang dirujuk produk tidak dapat diubah.');
                }
            }
            $response = $this->simpanCrud();
            $payload = json_decode($response->getBody(), true);
            if (($payload['success'] ?? false) && $this->db->transStatus()) {
                if (!$this->db->transCommit()) return $this->json(false, 'Commit jenis bahan gagal.');
                $committed = true;
            } else {
                if ($payload['success'] ?? false) return $this->json(false, 'Penyimpanan jenis bahan/kompatibilitas gagal; perubahan dibatalkan.');
            }
            return $response;
        } finally {
            // Juga membersihkan transaksi ketika guard mengembalikan response lebih awal.
            if (!$committed) $this->db->transRollback();
        }
    }

    protected function dataSimpanResponse(bool $isUpdate, array $data): array
    {
        $id = $isUpdate ? (int) $data['id'] : (int) $this->model->getInsertID();
        $this->model->syncMachines($id, $this->machineIds);
        return ['id' => $id];
    }

    public function dropdown()
    {
        $query = $this->model->select('id,nama,kategori,rumus');
        $kategori = $this->request->getGet('kategori');
        if (in_array($kategori, ['0', '1'], true)) $query->where('kategori', $kategori);
        $machine = $this->request->getGet('mesin_tipe_id');
        if (is_string($machine) && ctype_digit($machine)) {
            $query->whereIn('id', static fn (BaseBuilder $sub) => $sub->select('bahan_jenis_id')->from('dp_bahan_jenis_mesin_tipe')->where('mesin_tipe_id', $machine));
        }
        return $this->response->setJSON($query->orderBy('nama')->findAll());
    }
}