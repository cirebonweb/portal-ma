<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePrintingTransaction extends Migration
{
    public function up()
    {
        // dp_nomor_urut
        $this->forge->addField([
            'kode'           => ['type' => 'VARCHAR', 'constraint' => 30],
            'nomor_terakhir' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'updated_at'     => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        $this->forge->addKey('kode', true);
        $this->forge->createTable('dp_nomor_urut');

        // dp_penawaran
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'konsumen_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'no_penawaran'   => ['type' => 'VARCHAR', 'constraint' => 20],
            'tgl_penawaran'  => ['type' => 'DATE'],
            'berlaku_sampai' => ['type' => 'DATE'],
            'subtotal'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'diskon_persen'  => ['type' => 'DECIMAL', 'constraint' => '5,2', 'unsigned' => true, 'default' => 0],
            'diskon_nominal' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'diskon_efektif' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'total'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'status'         => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 0],
            'disetujui_at'   => ['type' => 'DATETIME', 'null' => true],
            'disetujui_oleh' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'keterangan'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'user_buat'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'user_ubah'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'     => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'     => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['tgl_penawaran', 'berlaku_sampai']);
        $this->forge->addKey('status');
        $this->forge->addUniqueKey('no_penawaran');
        $this->forge->addForeignKey('konsumen_id', 'konsumen', 'id', 'CASCADE', 'RESTRICT');
        foreach (['disetujui_oleh', 'user_buat', 'user_ubah'] as $field) $this->forge->addForeignKey($field, 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('dp_penawaran');

        // dp_penawaran_isi
        $this->forge->addField([
            'id'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'penawaran_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'urutan_item'       => ['type' => 'SMALLINT', 'constraint' => 5, 'unsigned' => true],
            'produk_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'finishing_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'tema'              => ['type' => 'VARCHAR', 'constraint' => 255],
            'finishing_custom'  => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'lebar'             => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 0],
            'panjang'           => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 0],
            'luas'              => ['type' => 'DECIMAL', 'constraint' => '9,2', 'default' => 0],
            'qty'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 1],
            'target_selesai'    => ['type' => 'DATE', 'null' => true],
            'harga'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'promo_nominal'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'jumlah'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'alokasi_diskon'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'harga_min'         => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 0],
            'keterangan_legacy' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'        => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'        => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('target_selesai');
        $this->forge->addUniqueKey(['penawaran_id', 'urutan_item']);
        $this->forge->addForeignKey('penawaran_id', 'dp_penawaran', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('produk_id', 'dp_produk', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('finishing_id', 'dp_finishing', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('dp_penawaran_isi');

        // dp_nota
        $this->forge->addField([
            'id'                      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'konsumen_id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'penawaran_id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'no_nota'                 => ['type' => 'VARCHAR', 'constraint' => 10],
            'tgl_nota'                => ['type' => 'DATE'],
            'subtotal'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'diskon_persen'           => ['type' => 'DECIMAL', 'constraint' => '5,2', 'unsigned' => true, 'default' => 0],
            'diskon_nominal'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'diskon_efektif'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'total'                   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'bayar'                   => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'legacy_bayar'            => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'sisa'                    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'kelebihan_bayar'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'status_nota'             => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 0],
            'status_barang'           => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 0],
            'alasan_batal'            => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'diskon_validasi_user_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'diskon_validasi_at'      => ['type' => 'DATETIME', 'null' => true],
            'is_legacy'               => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 0],
            'user_buat'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'user_ubah'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'              => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'              => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('tgl_nota');
        $this->forge->addKey(['konsumen_id', 'tgl_nota']);
        $this->forge->addKey('status_nota');
        $this->forge->addKey('status_barang');
        $this->forge->addKey('is_legacy');
        $this->forge->addUniqueKey('no_nota');
        $this->forge->addUniqueKey('penawaran_id');
        $this->forge->addForeignKey('konsumen_id', 'konsumen', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('penawaran_id', 'dp_penawaran', 'id', 'CASCADE', 'RESTRICT');
        foreach (['diskon_validasi_user_id', 'user_buat', 'user_ubah'] as $field) $this->forge->addForeignKey($field, 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('dp_nota');

        // dp_nota_isi
        $this->forge->addField([
            'id'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'nota_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'urutan_item'       => ['type' => 'SMALLINT', 'constraint' => 5, 'unsigned' => true],
            'produk_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'finishing_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'kode'              => ['type' => 'VARCHAR', 'constraint' => 20],
            'tema'              => ['type' => 'VARCHAR', 'constraint' => 255],
            'finishing_custom'  => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'lebar'             => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 0],
            'panjang'           => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 0],
            'luas'              => ['type' => 'DECIMAL', 'constraint' => '9,2', 'default' => 0],
            'qty'               => ['type' => 'DECIMAL', 'constraint' => '9,2', 'default' => 1],
            'target_selesai'    => ['type' => 'DATE', 'null' => true],
            'kategori_snapshot' => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true],
            'rumus_snapshot'    => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true],
            'hpp_satuan'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'hpp_total'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'harga'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'promo_nominal'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'jumlah'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'alokasi_diskon'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'jumlah_bersih'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'harga_min'         => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 0],
            'status_cetak'      => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 1],
            'qty_diambil'       => ['type' => 'DECIMAL', 'constraint' => '9,2', 'default' => 0],
            'status_barang'     => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 0],
            'keterangan_legacy' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'        => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'        => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('target_selesai');
        $this->forge->addKey('status_cetak');
        $this->forge->addKey('status_barang');
        $this->forge->addUniqueKey(['nota_id', 'urutan_item']);
        $this->forge->addUniqueKey('kode');
        $this->forge->addForeignKey('nota_id', 'dp_nota', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('produk_id', 'dp_produk', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('finishing_id', 'dp_finishing', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('dp_nota_isi');

        // dp_nota_bayar
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'nota_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'urutan'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'tgl_bayar'    => ['type' => 'DATE'],
            'shift'        => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 0],
            'metode_bayar' => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'null' => true],
            'uang_terima'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'uang_kembali' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'uang_bayar'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'bukti_bayar'  => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'keterangan'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'is_legacy'    => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 0],
            'user_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'   => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'   => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['tgl_bayar', 'shift', 'metode_bayar']);
        $this->forge->addUniqueKey(['nota_id', 'urutan']);
        $this->forge->addForeignKey('nota_id', 'dp_nota', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('dp_nota_bayar');
    }

    public function down()
    {
        foreach (['dp_nota_bayar', 'dp_nota_isi', 'dp_nota', 'dp_penawaran_isi', 'dp_penawaran', 'dp_nomor_urut'] as $table) $this->forge->dropTable($table, true);
    }
}
