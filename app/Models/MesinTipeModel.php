<?php

namespace App\Models;

class MesinTipeModel extends KonsumenTipeModel
{
    protected $table = 'mesin_tipe';
    protected $validationRules = [
        'id' => 'permit_empty|is_natural_no_zero',
        'nama' => 'required|string|max_length[30]|is_unique[mesin_tipe.nama,id,{id}]',
    ];
    protected $beforeDelete = ['protectCompatibility'];

    protected function protectCompatibility(array $data): array
    {
        if ($this->db->table('dp_bahan_jenis_mesin_tipe')->whereIn('mesin_tipe_id', $data['id'])->countAllResults() > 0) {
            throw new \DomainException('Tipe mesin masih digunakan pada kompatibilitas bahan.');
        }
        return $data;
    }
}