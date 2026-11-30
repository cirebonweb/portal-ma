<?php

namespace App\Models;

use CodeIgniter\Model;

class KonsumenTipeModel extends Model
{
    protected $table = 'konsumen_tipe';
    protected $returnType = 'object';
    protected $allowedFields = ['nama'];
    protected $useTimestamps = true;
    protected $validationRules = [
        'id' => 'permit_empty|is_natural_no_zero',
        'nama' => 'required|string|max_length[30]|is_unique[konsumen_tipe.nama,id,{id}]',
    ];

    public function tabel()
    {
        return $this->builder()->select('id,nama,created_at,updated_at');
    }

    // CORE memakai is_callable(), sedangkan Model::__call membuatnya true walau method tidak ada.
    public function getIdCustom($id)
    {
        return $this->find($id);
    }
}