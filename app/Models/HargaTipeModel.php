<?php

namespace App\Models;

use CodeIgniter\Model;

class HargaTipeModel extends Model
{
    protected $table = 'dp_harga_tipe';
    protected $returnType = 'object';
    protected $allowedFields = ['konsumen_tipe_id', 'produk_id', 'harga'];
    protected $useTimestamps = true;
    protected $validationRules = [
        'id' => 'permit_empty|is_natural_no_zero',
        'konsumen_tipe_id' => 'required|is_natural_no_zero|is_not_unique[konsumen_tipe.id]',
        'produk_id' => 'required|is_natural_no_zero|is_not_unique[dp_produk.id]',
        'harga' => 'required|is_natural_no_zero|less_than_equal_to[4294967295]',
    ];
    public const OWNER = 'konsumen_tipe_id';

    public function tabel()
    {
        return $this->db->table($this->table . ' a')->select('a.id,a.konsumen_tipe_id,a.produk_id,a.harga,b.nama AS pemilik,c.nama AS produk,c.harga AS harga_produk,c.status AS produk_status')
            ->join('konsumen_tipe b', 'b.id=a.konsumen_tipe_id')->join('dp_produk c', 'c.id=a.produk_id');
    }

    public function getIdCustom($id)
    {
        return $this->find($id);
    }

    /** Database unique tetap penjamin akhir jika terjadi request bersamaan. */
    public function duplicate(array $data): bool
    {
        $query = $this->where(static::OWNER, $data[static::OWNER])->where('produk_id', $data['produk_id']);
        if (!empty($data['id'])) $query->where('id !=', $data['id']);
        return $query->countAllResults() > 0;
    }
}