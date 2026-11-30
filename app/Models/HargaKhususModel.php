<?php

namespace App\Models;

class HargaKhususModel extends HargaTipeModel
{
    protected $table = 'dp_harga_khusus';
    protected $allowedFields = ['konsumen_id', 'produk_id', 'harga'];
    protected $validationRules = [
        'id' => 'permit_empty|is_natural_no_zero',
        'konsumen_id' => 'required|is_natural_no_zero|is_not_unique[konsumen.id]',
        'produk_id' => 'required|is_natural_no_zero|is_not_unique[dp_produk.id]',
        'harga' => 'required|is_natural_no_zero|less_than_equal_to[4294967295]',
    ];
    public const OWNER = 'konsumen_id';

    public function tabel()
    {
        return $this->db->table($this->table . ' a')->select('a.id,a.konsumen_id,a.produk_id,a.harga,b.nama AS pemilik,c.nama AS produk,c.harga AS harga_produk,c.status AS produk_status')
            ->join('konsumen b', 'b.id=a.konsumen_id')->join('dp_produk c', 'c.id=a.produk_id')->whereIn('b.divisi', [0, 1]);
    }

    public function getIdCustom($id)
    {
        return $this->select('dp_harga_khusus.*')->join('konsumen', 'konsumen.id=dp_harga_khusus.konsumen_id')->whereIn('konsumen.divisi', [0, 1])->find($id);
    }
}