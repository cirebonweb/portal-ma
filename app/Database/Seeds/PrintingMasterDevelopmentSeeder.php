<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/** Sampel anonim, bukan importer MDE atau harga resmi. Aman dijalankan ulang. */
class PrintingMasterDevelopmentSeeder extends Seeder
{
    public function run()
    {
        $target = $this->db->query('SELECT DATABASE() AS nama')->getRow()->nama;
        if (! in_array(ENVIRONMENT, ['development', 'testing'], true) || ! in_array($target, ['portal_ma', 'portal_ma_test'], true)) {
            throw new \RuntimeException('Seeder hanya untuk database development Portal MA terverifikasi.');
        }
        $this->db->transException(true)->transStart();
        foreach (['Retail', 'Corporate'] as $tipe) {
            $row = $this->db->table('konsumen_tipe')->where('nama', $tipe)->get()->getRow();
            if ($row === null) {
                $this->db->table('konsumen_tipe')->insert(['nama' => $tipe]);
                $id = $this->db->insertID();
            } else {
                $id = $row->id;
            }
            $nama = 'DEV Sampel ' . $tipe;
            if ($this->db->table('konsumen')->where('nama', $nama)->countAllResults() === 0) {
                $this->db->table('konsumen')->insert(['konsumen_tipe_id' => $id, 'nama' => $nama, 'perusahaan' => 'Usaha Contoh Development', 'kota' => 'Cirebon', 'email' => strtolower($tipe) . '@example.test', 'divisi' => 1]);
            }
        }
        foreach (['Outdoor', 'Indoor'] as $nama) {
            if ($this->db->table('mesin_tipe')->where('nama', $nama)->countAllResults() === 0) $this->db->table('mesin_tipe')->insert(['nama' => $nama]);
        }
        foreach ([['kategori' => 0, 'kode' => 'DEV-FLX340', 'nama' => 'DEV Flexy 340', 'gsm' => 340, 'rumus' => 0], ['kategori' => 1, 'kode' => 'DEV-RANGKA', 'nama' => 'DEV Rangka X-Banner', 'gsm' => 0, 'rumus' => 1]] as $bahan) {
            if ($this->db->table('dp_bahan_jenis')->where('kode', $bahan['kode'])->countAllResults() === 0) {
                $this->db->table('dp_bahan_jenis')->insert($bahan);
                $id = $this->db->insertID();
                if ($bahan['kategori'] === 0) {
                    foreach ($this->db->table('mesin_tipe')->whereIn('nama', ['Outdoor', 'Indoor'])->get()->getResult() as $mesin) {
                        $this->db->table('dp_bahan_jenis_mesin_tipe')->insert(['bahan_jenis_id' => $id, 'mesin_tipe_id' => $mesin->id]);
                    }
                }
            }
        }
        $bahan = $this->db->table('dp_bahan_jenis')->where('kode', 'DEV-FLX340')->get()->getRow()->id;
        $material = $this->db->table('dp_bahan_jenis')->where('kode', 'DEV-RANGKA')->get()->getRow()->id;
        // MDE rumus 1=luas/2=qty dipetakan menjadi 0=luas/1=qty. Nilai HPP/promo dummy.
        foreach ([
            ['nama' => 'DEV Flexy 340', 'kategori' => 0, 'bahan_jenis_id' => $bahan, 'lebar' => 1, 'panjang' => 1, 'rumus' => 0, 'hpp' => 12000, 'harga' => 28000, 'promo' => 1000, 'promo_awal' => '2026-11-01', 'promo_akhir' => '2026-12-31'],
            ['nama' => 'DEV X-Banner Paket', 'kategori' => 0, 'bahan_jenis_id' => $bahan, 'material_jenis_id' => $material, 'lebar' => 0.6, 'panjang' => 1.6, 'rumus' => 1, 'hpp' => 40000, 'harga' => 78000],
            ['nama' => 'DEV Jasa Desain', 'kategori' => 1, 'lebar' => 0, 'panjang' => 0, 'rumus' => 1, 'hpp' => 10000, 'harga' => 35000],
        ] as $produk) {
            if ($this->db->table('dp_produk')->where('nama', $produk['nama'])->countAllResults() === 0) $this->db->table('dp_produk')->insert($produk);
        }
        foreach (['DEV Tanpa Finishing', 'DEV Mata Itik'] as $nama) {
            if ($this->db->table('dp_finishing')->where('nama', $nama)->countAllResults() === 0) $this->db->table('dp_finishing')->insert(['nama' => $nama]);
        }
        $this->db->transComplete();
        if (! $this->db->transStatus()) throw new \RuntimeException('Seeder master gagal.');
    }
}