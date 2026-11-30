<?php

namespace App\Models;

use CodeIgniter\Model;

class ProdukModel extends Model
{
    public const PUBLIC_FIELDS = 'id,kategori,nama,bahan_jenis_id,material_jenis_id,lebar,panjang,rumus,harga,promo,promo_awal,promo_akhir,unggulan,status';
    protected $table = 'dp_produk';
    protected $returnType = 'object';
    protected $allowedFields = ['kategori', 'nama', 'bahan_jenis_id', 'material_jenis_id', 'lebar', 'panjang', 'rumus', 'hpp', 'harga', 'promo', 'promo_awal', 'promo_akhir', 'unggulan', 'status'];
    protected $useTimestamps = true;
    protected $validationRules = [
        'id' => 'permit_empty|is_natural_no_zero',
        'kategori' => 'required|in_list[0,1]',
        'nama' => 'required|string|max_length[100]|is_unique[dp_produk.nama,id,{id}]',
        'bahan_jenis_id' => 'permit_empty|is_natural_no_zero|is_not_unique[dp_bahan_jenis.id]',
        'material_jenis_id' => 'permit_empty|is_natural_no_zero|is_not_unique[dp_bahan_jenis.id]',
        'lebar' => 'required|decimal|greater_than_equal_to[0]|less_than_equal_to[999.99]|regex_match[/\A[0-9]+(?:\.[0-9]{1,2})?\z/]',
        'panjang' => 'required|decimal|greater_than_equal_to[0]|less_than_equal_to[999.99]|regex_match[/\A[0-9]+(?:\.[0-9]{1,2})?\z/]',
        'rumus' => 'required|in_list[0,1]',
        'hpp' => 'required|is_natural|less_than_equal_to[4294967295]',
        'harga' => 'required|is_natural_no_zero|less_than_equal_to[4294967295]',
        'promo' => 'permit_empty|is_natural|less_than_equal_to[4294967295]',
        'promo_awal' => 'permit_empty|valid_date[Y-m-d]',
        'promo_akhir' => 'permit_empty|valid_date[Y-m-d]',
        'unggulan' => 'required|in_list[0,1]',
        'status' => 'required|in_list[0,1]',
    ];

    public function tabel()
    {
        return $this->builder()->select(self::PUBLIC_FIELDS);
    }

    public function getIdCustom($id)
    {
        return $this->select(self::PUBLIC_FIELDS)->find($id);
    }

    /** Validasi lintas field; dipanggil di dalam transaksi master, bukan browser. */
    public function businessError(array $data): ?string
    {
        foreach (['bahan_jenis_id' => 0, 'material_jenis_id' => 1] as $field => $category) {
            if (!empty($data[$field])) {
                $row = $this->db->table('dp_bahan_jenis')->where('id', $data[$field])->get()->getRow();
                if (!$row || (int) $row->kategori !== $category) return 'Kategori bahan/material tidak sesuai.';
            }
        }
        if ((float) $data['harga'] <= (float) $data['hpp']) return 'Harga harus lebih besar daripada HPP.';
        $hasPromo = $data['promo'] !== null && $data['promo'] !== '';
        if ($hasPromo) {
            if (empty($data['promo_awal']) || empty($data['promo_akhir']) || $data['promo_awal'] > $data['promo_akhir']) return 'Periode promo lengkap dan berurutan wajib diisi.';
            // promo adalah potongan nominal, bukan harga akhir (Audit C/K-39).
            if ((float) $data['promo'] >= (float) $data['harga'] || (float) $data['harga'] - (float) $data['promo'] <= (float) $data['hpp']) return 'Harga setelah potongan promo harus lebih besar daripada HPP.';
        } elseif (!empty($data['promo_awal']) || !empty($data['promo_akhir'])) return 'Tanggal promo memerlukan nilai potongan promo.';
        if (!empty($data['id'])) {
            $minimum = $this->db->query('SELECT MIN(harga) AS harga FROM (SELECT harga FROM dp_harga_tipe WHERE produk_id=? UNION ALL SELECT harga FROM dp_harga_khusus WHERE produk_id=?) AS tarif', [$data['id'], $data['id']])->getRow()->harga;
            if ($minimum !== null && (float) $minimum <= (float) $data['hpp']) return 'HPP baru tidak boleh menyamai/melebihi tarif tipe atau khusus yang tersimpan.';
        }
        return null;
    }
}