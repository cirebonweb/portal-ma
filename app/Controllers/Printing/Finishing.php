<?php

namespace App\Controllers\Printing;

use App\Models\FinishingModel;

class Finishing extends KonsumenTipe
{
    protected $modelClass = FinishingModel::class;

    protected function dataTabel(\stdClass $row): array
    {
        if (!(new \App\Libraries\PrintingAccess())->allows('printing.h20', auth()->user())) {
            return [$row->id, esc($row->nama), (int) $row->status ? 'Aktif' : 'Nonaktif', 'Readonly'];
        }
        $data = parent::dataTabel($row);
        array_splice($data, 2, 0, [(int) $row->status ? 'Aktif' : 'Nonaktif']);
        return $data;
    }

    protected function dataSimpan(): array
    {
        return $this->request->getPost(['id', 'nama', 'status']);
    }

    public function dropdown()
    {
        return $this->response->setJSON($this->model->select('id,nama')->where('status', 1)->orderBy('nama')->findAll());
    }
}