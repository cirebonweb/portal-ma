<?php

namespace App\Controllers\Printing;

use App\Controllers\BaseController;
use App\Models\KonsumenModel;
use Cirebonweb\Controllers\Traits\CrudTrait;
use CodeIgniter\Database\BaseBuilder;

class Konsumen extends BaseController
{
    use CrudTrait { simpan as private simpanCrud; hapus as private hapusCrud; }

    protected $modelClass = KonsumenModel::class;
    protected $searchable = ['a.nama', 'a.perusahaan', 'b.nama'];
    protected $orderable = ['a.id', 'b.nama', 'a.nama', 'a.perusahaan', 'a.divisi'];

    public function index(): string
    {
        return view('printing/konsumen', ['pageTitle' => 'Konsumen Printing']);
    }

    protected function filterTabel(BaseBuilder $builder): BaseBuilder
    {
        $tipe = $this->request->getPost('filter_tipe');
        if (is_string($tipe) && ctype_digit($tipe)) $builder->where('a.konsumen_tipe_id', $tipe);
        return $builder;
    }

    protected function dataTabel(\stdClass $row): array
    {
        return [$row->id, esc($row->tipe), esc($row->nama), esc($row->perusahaan ?? ''), (int) $row->divisi === 0 ? 'Umum' : 'Printing',
            '<button class="btn btn-sm btn-dark" data-edit="' . $row->id . '">Edit</button> <button class="btn btn-sm btn-danger" data-delete="' . $row->id . '">Hapus</button>'];
    }

    protected function dataSimpan(): array
    {
        return $this->request->getPost(['id', 'konsumen_tipe_id', 'nama', 'perusahaan', 'alamat', 'kota', 'whatsapp', 'telegram_id', 'email', 'divisi']);
    }

    protected function dataSimpanResponse(bool $isUpdate, array $data): array
    {
        return ['id' => $isUpdate ? (int) $data['id'] : (int) $this->model->getInsertID()];
    }

    public function simpan(): \CodeIgniter\HTTP\ResponseInterface
    {
        if (($res = $this->ajax()) !== null) return $res;
        $id = $this->request->getPost('id');
        if ($id !== null && $id !== '' && (! is_string($id) || ! ctype_digit($id) || ! $this->model->getIdCustom($id))) {
            return $this->json(false, 'Konsumen tidak ditemukan dalam scope Printing.', null, 404);
        }
        return $this->simpanCrud();
    }

    public function hapus(): \CodeIgniter\HTTP\ResponseInterface
    {
        if (($res = $this->ajax()) !== null) return $res;
        $id = $this->request->getPost('id');
        if (! is_string($id) || ! ctype_digit($id) || ! $this->model->getIdCustom($id)) {
            return $this->json(false, 'Konsumen tidak ditemukan dalam scope Printing.', null, 404);
        }
        return $this->hapusCrud();
    }

    public function dropdown()
    {
        $query = $this->model->select('id,nama,konsumen_tipe_id')->whereIn('divisi', [0, 1]);
        $search = $this->request->getGet('q');
        if (is_string($search) && $search !== '') $query->like('nama', substr($search, 0, 100));
        return $this->response->setJSON($query->orderBy('nama')->findAll(50));
    }
}