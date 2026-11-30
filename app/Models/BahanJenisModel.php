<?php

namespace App\Models;

use CodeIgniter\Model;

class BahanJenisModel extends Model
{
    protected $table = 'dp_bahan_jenis';
    protected $returnType = 'object';
    protected $allowedFields = ['kategori', 'kode', 'nama', 'gsm', 'rumus'];
    protected $useTimestamps = true;
    protected $validationRules = [
        'id' => 'permit_empty|is_natural_no_zero',
        'kategori' => 'required|in_list[0,1]',
        'kode' => 'required|string|max_length[30]|is_unique[dp_bahan_jenis.kode,id,{id}]',
        'nama' => 'required|string|max_length[100]',
        'gsm' => 'required|is_natural|less_than_equal_to[65535]',
        'rumus' => 'required|in_list[0,1]',
    ];
    protected $beforeDelete = ['protectProducts'];

    public function tabel()
    {
        return $this->builder()->select('id,kategori,kode,nama,gsm,rumus');
    }

    public function getIdCustom($id)
    {
        $row = $this->find($id);
        if ($row !== null) {
            $row->mesin_tipe_id = array_column($this->db->table('dp_bahan_jenis_mesin_tipe')->select('mesin_tipe_id')->where('bahan_jenis_id', $id)->get()->getResultArray(), 'mesin_tipe_id');
        }
        return $row;
    }

    public function syncMachines(int $id, array $ids): void
    {
        // Controller memiliki transaksi + row lock induk sebelum memanggil ini.
        $pivot = $this->db->table('dp_bahan_jenis_mesin_tipe');
        if (!$pivot->where('bahan_jenis_id', $id)->delete()) throw new \RuntimeException('Gagal menghapus kompatibilitas lama.');
        if ($ids !== [] && $pivot->insertBatch(array_map(static fn ($machine) => ['bahan_jenis_id' => $id, 'mesin_tipe_id' => $machine], $ids)) === false) {
            throw new \RuntimeException('Gagal menyimpan kompatibilitas mesin.');
        }
    }

    protected function protectProducts(array $data): array
    {
        $ids = $data['id'];
        if ($this->db->table('dp_produk')->groupStart()->whereIn('bahan_jenis_id', $ids)->orWhereIn('material_jenis_id', $ids)->groupEnd()->countAllResults() > 0) {
            throw new \DomainException('Jenis bahan/material masih dirujuk produk.');
        }
        return $data;
    }
}