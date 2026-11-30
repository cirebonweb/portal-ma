<?php

namespace App\Controllers\Printing;

use App\Controllers\BaseController;
use App\Models\HargaTipeModel;
use Cirebonweb\Controllers\Traits\CrudTrait;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\HTTP\ResponseInterface;

class HargaTipe extends BaseController
{
    use CrudTrait { hapus as private hapusCrud; }

    protected $modelClass = HargaTipeModel::class;
    protected $searchable = ['b.nama', 'c.nama'];
    protected $orderable = ['a.id', 'b.nama', 'c.nama', 'c.harga', 'a.harga'];

    public function index(): string
    {
        return view('printing/harga', ['pageTitle' => 'Harga Tipe & Harga Khusus']);
    }

    protected function filterTabel(BaseBuilder $builder): BaseBuilder
    {
        foreach (['pemilik' => $this->model::OWNER, 'produk' => 'produk_id'] as $filter => $field) {
            $value = $this->request->getPost('filter_' . $filter);
            if (is_string($value) && ctype_digit($value)) $builder->where('a.' . $field, $value);
        }
        return $builder;
    }

    protected function dataTabel(\stdClass $row): array
    {
        return [$row->id, esc($row->pemilik), esc($row->produk) . ((int) $row->produk_status ? '' : ' (Nonaktif)'), $row->harga_produk, $row->harga,
            '<button class="btn btn-sm btn-dark" data-edit="' . $row->id . '">Edit</button> <button class="btn btn-sm btn-danger" data-delete="' . $row->id . '">Hapus</button>'];
    }

    public function simpan(): ResponseInterface
    {
        if (($res = $this->ajax()) !== null) return $res;
        $owner = $this->model::OWNER;
        $data = $this->request->getPost(['id', $owner, 'produk_id', 'harga']);
        if ($data['id'] === '') $data['id'] = null;
        if (!$this->model->validate($data)) return $this->json(false, $this->model->errors());
        $this->db->transBegin();
        $committed = false;
        try {
            // Lock produk yang sama dengan update HPP produk: tarif tidak dapat lolos HPP stale.
            $product = $this->db->query('SELECT id,hpp,status FROM dp_produk WHERE id=? FOR UPDATE', [$data['produk_id']])->getRow();
            if (!$product || !(int) $product->status) return $this->json(false, 'Pilih produk aktif.');
            if (!empty($data['id']) && !$this->model->getIdCustom($data['id'])) return $this->json(false, 'Tarif tidak ditemukan dalam scope Printing.', null, 404);
            if ($owner === 'konsumen_id') {
                $consumer = $this->db->query('SELECT divisi FROM konsumen WHERE id=? FOR UPDATE', [$data[$owner]])->getRow();
                if (!$consumer || !in_array((int) $consumer->divisi, [0, 1], true)) return $this->json(false, 'Pilih konsumen Umum/Printing yang terdaftar.');
            }
            if ((int) $data['harga'] <= (int) $product->hpp) return $this->json(false, 'Tarif wajib lebih besar daripada HPP produk.');
            if ($this->model->duplicate($data)) return $this->json(false, 'Pasangan konsumen/tipe dan produk sudah memiliki tarif.');
            if (!$this->model->save($data)) return $this->json(false, $this->model->errors());
            if (!$this->db->transStatus()) return $this->json(false, 'Penyimpanan tarif gagal.');
            $id = !empty($data['id']) ? (int) $data['id'] : (int) $this->model->getInsertID();
            $this->db->transCommit();
            $committed = true;
            return $this->json(true, 'Tarif disimpan.', ['id' => $id]);
        } catch (\CodeIgniter\Database\Exceptions\DatabaseException $error) {
            log_message('error', 'Tarif master: ' . $error->getMessage());
            return $this->json(false, 'Pasangan tarif/relasi berubah; muat ulang dan periksa data.');
        } finally { if (!$committed) $this->db->transRollback(); }
    }

    public function hapus(): ResponseInterface
    {
        if (($res = $this->ajax()) !== null) return $res;
        $id = $this->request->getPost('id');
        if (!is_string($id) || !ctype_digit($id) || !$this->model->getIdCustom($id)) return $this->json(false, 'Tarif tidak ditemukan dalam scope Printing.', null, 404);
        return $this->hapusCrud(); // Harga transaksi adalah snapshot, bukan referensi ke baris tarif.
    }
}