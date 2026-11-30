<?php

namespace App\Controllers\Printing;

use App\Controllers\BaseController;
use App\Models\KonsumenTipeModel;
use Cirebonweb\Controllers\Traits\CrudTrait;

class KonsumenTipe extends BaseController
{
    use CrudTrait;

    protected $modelClass = KonsumenTipeModel::class;
    protected $searchable = ['nama'];
    protected $orderable = ['id', 'nama'];

    protected function dataTabel(\stdClass $row): array
    {
        return [$row->id, esc($row->nama), '<button class="btn btn-sm btn-dark" data-edit="' . $row->id . '">Edit</button> <button class="btn btn-sm btn-danger" data-delete="' . $row->id . '">Hapus</button>'];
    }

    protected function dataSimpan(): array
    {
        return $this->request->getPost(['id', 'nama']);
    }

    protected function dataSimpanResponse(bool $isUpdate, array $data): array
    {
        return ['id' => $isUpdate ? (int) $data['id'] : (int) $this->model->getInsertID()];
    }

    public function dropdown()
    {
        return $this->response->setJSON($this->model->select('id,nama')->orderBy('nama')->findAll());
    }
}