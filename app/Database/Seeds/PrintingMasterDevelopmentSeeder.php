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
        $this->db->transComplete();
        if (! $this->db->transStatus()) throw new \RuntimeException('Seeder master gagal.');
    }
}