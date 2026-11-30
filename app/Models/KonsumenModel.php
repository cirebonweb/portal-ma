<?php

namespace App\Models;

use CodeIgniter\Model;

class KonsumenModel extends Model
{
    protected $table = 'konsumen';
    protected $returnType = 'object';
    protected $allowedFields = ['konsumen_tipe_id', 'nama', 'perusahaan', 'alamat', 'kota', 'whatsapp', 'telegram_id', 'email', 'divisi'];
    protected $useTimestamps = true;
    protected $validationRules = [
        'id' => 'permit_empty|is_natural_no_zero',
        'konsumen_tipe_id' => 'required|is_natural_no_zero|is_not_unique[konsumen_tipe.id]',
        'nama' => 'required|string|max_length[100]|is_unique[konsumen.nama,id,{id}]',
        'perusahaan' => 'permit_empty|string|max_length[100]',
        'alamat' => 'permit_empty|string|max_length[255]',
        'kota' => 'permit_empty|string|max_length[50]',
        'whatsapp' => 'permit_empty|regex_match[/\A\+?[0-9 ()-]{6,20}\z/]',
        'telegram_id' => 'permit_empty|string|max_length[50]',
        'email' => 'permit_empty|valid_email|max_length[100]',
        'divisi' => 'required|in_list[0,1]',
    ];

    public function tabel()
    {
        return $this->db->table('konsumen a')->select('a.*,b.nama AS tipe')
            ->join('konsumen_tipe b', 'b.id=a.konsumen_tipe_id')->whereIn('a.divisi', [0, 1]);
    }

    public function getIdCustom($id)
    {
        return $this->whereIn('divisi', [0, 1])->find($id);
    }
}