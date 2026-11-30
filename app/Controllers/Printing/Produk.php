<?php

namespace App\Controllers\Printing;

use App\Controllers\BaseController;
use App\Libraries\PrintingAccess;
use App\Models\ProdukModel;
use Cirebonweb\Controllers\Traits\CrudTrait;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\HTTP\ResponseInterface;

class Produk extends BaseController
{
    use CrudTrait { getId as private getPublicId; }

    protected $modelClass = ProdukModel::class;
    protected $searchable = ['nama'];
    protected $orderable = ['id', 'kategori', 'nama', 'rumus', 'harga', 'promo', 'status'];

    public function index(): string
    {
        return view('printing/produk', ['pageTitle' => 'Produk & Finishing', 'canManage' => (new PrintingAccess())->allows('printing.h20', auth()->user())]);
    }

    protected function filterTabel(BaseBuilder $builder): BaseBuilder
    {
        foreach (['kategori', 'status'] as $field) {
            $value = $this->request->getPost('filter_' . $field);
            if (in_array($value, ['0', '1'], true)) $builder->where($field, $value);
        }
        return $builder;
    }

    protected function dataTabel(\stdClass $row): array
    {
        $manage = (new PrintingAccess())->allows('printing.h20', auth()->user());
        return [$row->id, (int) $row->kategori ? 'Jasa' : 'Cetak', esc($row->nama), (int) $row->rumus ? 'Qty' : 'Luas', $row->harga, $row->promo ?? '', (int) $row->status ? 'Aktif' : 'Nonaktif',
            $manage ? '<button class="btn btn-sm btn-dark" data-edit="' . $row->id . '">Edit</button> <button class="btn btn-sm btn-danger" data-delete="' . $row->id . '">Hapus</button>' : 'Readonly'];
    }

    public function getId(): ResponseInterface
    {
        return $this->getPublicId(); // Tidak pernah mengirim HPP, bahkan untuk H19.
    }

    public function hpp(): ResponseInterface
    {
        if (($res = $this->ajax()) !== null) return $res;
        $id = $this->request->getPost('id');
        if (!is_string($id) || !ctype_digit($id)) return $this->json(false, 'ID tidak valid.', null, 400);
        $row = $this->model->select('id,hpp')->find($id);
        return $row ? $this->json(true, null, $row) : $this->json(false, 'Produk tidak ditemukan.', null, 404);
    }

    public function simpan(): ResponseInterface
    {
        if (($res = $this->ajax()) !== null) return $res;
        $data = $this->request->getPost(['id', 'kategori', 'nama', 'bahan_jenis_id', 'material_jenis_id', 'lebar', 'panjang', 'rumus', 'hpp', 'harga', 'promo', 'promo_awal', 'promo_akhir', 'unggulan', 'status']);
        foreach ($data as &$value) if ($value === '') $value = null;
        unset($value);
        if (!$this->model->validate($data)) return $this->json(false, $this->model->errors());
        if (!$this->db->transBegin()) return $this->json(false, 'Transaksi produk tidak dapat dimulai.');
        $committed = false;
        try {
            if (!empty($data['id']) && !$this->db->query('SELECT id FROM dp_produk WHERE id=? FOR UPDATE', [$data['id']])->getRow()) return $this->json(false, 'Produk tidak ditemukan.', null, 404);
            if (($error = $this->model->businessError($data)) !== null) return $this->json(false, $error);
            if (!$this->model->save($data)) return $this->json(false, $this->model->errors());
            if (!$this->db->transStatus()) return $this->json(false, 'Penyimpanan produk gagal.');
            $id = !empty($data['id']) ? (int) $data['id'] : (int) $this->model->getInsertID();
            if (!$this->db->transCommit()) return $this->json(false, 'Commit produk gagal.');
            $committed = true;
            return $this->json(true, 'Produk disimpan.', ['id' => $id]);
        } catch (\CodeIgniter\Database\Exceptions\DatabaseException $error) {
            log_message('error', 'Produk master: ' . $error->getMessage());
            return $this->json(false, 'Relasi atau nilai unik produk berubah; muat ulang dan periksa data.');
        } finally { if (!$committed) $this->db->transRollback(); }
    }

    public function dropdown()
    {
        $query = $this->model->select(ProdukModel::PUBLIC_FIELDS)->where('status', 1);
        $category = $this->request->getGet('kategori');
        if (in_array($category, ['0', '1'], true)) $query->where('kategori', $category);
        return $this->response->setJSON($query->orderBy('nama')->findAll());
    }
}