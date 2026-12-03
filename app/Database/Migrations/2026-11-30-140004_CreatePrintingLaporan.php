<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePrintingLaporan extends Migration
{
    public function up()
    {
        // dp_laporan
        $this->forge->addField([
            'id'                     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'tanggal'                => ['type' => 'DATE'],
            'shift'                  => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true],
            'pemasukan'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'pengeluaran'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'pendapatan'             => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'tunai'                  => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'transfer'               => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'qris'                   => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'nominal_setor_otomatis' => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'nominal_setor_aktual'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'selisih_setor'          => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'alasan_selisih'         => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'status'                 => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 0],
            'user_serah'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'user_terima'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'user_tahu'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'terkunci_oleh'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'diserahkan_at'          => ['type' => 'DATETIME', 'null' => true],
            'diterima_at'            => ['type' => 'DATETIME', 'null' => true],
            'diketahui_at'           => ['type' => 'DATETIME', 'null' => true],
            'terkunci_at'            => ['type' => 'DATETIME', 'null' => true],
            'is_legacy'              => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 0],
            'keterangan'             => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'user_buat'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'user_ubah'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'             => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'             => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('status');
        $this->forge->addUniqueKey(['tanggal', 'shift']);
        foreach (['user_serah', 'user_terima', 'user_tahu', 'terkunci_oleh', 'user_buat', 'user_ubah'] as $field) $this->forge->addForeignKey($field, 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('dp_laporan');

        // dp_laporan_isi
        $this->forge->addField([
            'id'                  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'laporan_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'nota_id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'nota_bayar_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'no_referensi_legacy' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'nama'                => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'qty'                 => ['type' => 'DECIMAL', 'constraint' => '9,2', 'default' => 0],
            'satuan'              => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'harga'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'pemasukan'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'pengeluaran'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'metode_bayar'        => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'null' => true],
            'status_bayar'        => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'null' => true],
            'keterangan'          => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'is_legacy'           => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 0],
            'user_buat'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'user_ubah'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'          => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'          => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['metode_bayar', 'status_bayar']);
        $this->forge->addUniqueKey('nota_bayar_id');
        $this->forge->addForeignKey('laporan_id', 'dp_laporan', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('nota_id', 'dp_nota', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('nota_bayar_id', 'dp_nota_bayar', 'id', 'CASCADE', 'RESTRICT');
        foreach (['user_buat', 'user_ubah'] as $field) $this->forge->addForeignKey($field, 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('dp_laporan_isi');

        // dp_laporan_log
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'laporan_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'user_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'aksi'           => ['type' => 'VARCHAR', 'constraint' => 30],
            'status_sebelum' => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'null' => true],
            'status_sesudah' => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'null' => true],
            'catatan'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'     => ['type' => 'TIMESTAMP', 'null' => true]
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('aksi');
        $this->forge->addForeignKey('laporan_id', 'dp_laporan', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('dp_laporan_log');

        // dp_nota_refund
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'nota_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'laporan_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'tgl_refund'    => ['type' => 'DATE'],
            'shift'         => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'null' => true],
            'metode_refund' => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true],
            'nominal'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'status_setor'  => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true],
            'alasan'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'user_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'created_at'    => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'    => ['type' => 'TIMESTAMP', 'null' => true]
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('tgl_refund');
        $this->forge->addForeignKey('nota_id', 'dp_nota', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('laporan_id', 'dp_laporan', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('dp_nota_refund');

        // dp_pengambilan
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'nota_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'no_spb'          => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'mode'            => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true],
            'tgl_pengambilan' => ['type' => 'DATE'],
            'nama_pengambil'  => ['type' => 'VARCHAR', 'constraint' => 100],
            'keterangan'      => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'user_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'created_at'      => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'      => ['type' => 'TIMESTAMP', 'null' => true]
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['nota_id', 'tgl_pengambilan']);
        $this->forge->addKey('no_spb');
        $this->forge->addForeignKey('nota_id', 'dp_nota', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('dp_pengambilan');

        // dp_pengambilan_isi
        $this->forge->addField([
            'pengambilan_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'nota_isi_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'qty'            => ['type' => 'DECIMAL', 'constraint' => '9,2']
        ]);
        $this->forge->addKey(['pengambilan_id', 'nota_isi_id'], true);
        $this->forge->addForeignKey('pengambilan_id', 'dp_pengambilan', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('nota_isi_id', 'dp_nota_isi', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('dp_pengambilan_isi');
    }

    public function down()
    {
        foreach ([
            'dp_pengambilan_isi', 'dp_pengambilan', 'dp_nota_refund', 'dp_laporan_log', 'dp_laporan_isi', 'dp_laporan'] as $table) $this->forge->dropTable($table, true);
    }
}
