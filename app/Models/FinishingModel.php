<?php

namespace App\Models;

class FinishingModel extends KonsumenTipeModel
{
    protected $table = 'dp_finishing';
    protected $allowedFields = ['nama', 'status'];
    protected $validationRules = [
        'id' => 'permit_empty|is_natural_no_zero',
        'nama' => 'required|string|max_length[100]|is_unique[dp_finishing.nama,id,{id}]',
        'status' => 'required|in_list[0,1]',
    ];

    public function tabel()
    {
        return $this->builder()->select('id,nama,status');
    }
}