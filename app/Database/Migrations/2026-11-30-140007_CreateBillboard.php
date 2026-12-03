<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateBillboard extends Migration
{
    public function up()
    {
        // bb_lahan = Lahan Billboard
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'nama'       => ['type' => 'VARCHAR', 'constraint' => 30],
            'created_at' => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at' => ['type' => 'TIMESTAMP', 'null' => true]
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('nama');
        $this->forge->createTable('bb_jenis');
        $this->forge->addField(['id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true], 'biaya' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true], 'periode' => ['type' => 'TINYINT', 'constraint' => 2, 'unsigned' => true], 'tgl_bayar' => ['type' => 'DATE'], 'tgl_awal' => ['type' => 'DATE'], 'tgl_akhir' => ['type' => 'DATE'], 'created_at' => ['type' => 'TIMESTAMP', 'null' => true], 'updated_at' => ['type' => 'TIMESTAMP', 'null' => true]]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('bb_lahan');

        // bb = Data Billboard
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'bb_jenis_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'bb_lahan_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'kode'         => ['type' => 'VARCHAR', 'constraint' => 10],
            'nama'         => ['type' => 'VARCHAR', 'constraint' => 100],
            'lebar'        => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 0],
            'panjang'      => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 0],
            'jumlah'       => ['type' => 'TINYINT', 'constraint' => 2, 'unsigned' => true],
            'alamat'       => ['type' => 'VARCHAR', 'constraint' => 100],
            'kota'         => ['type' => 'VARCHAR', 'constraint' => 50],
            'latitude'     => ['type' => 'DOUBLE', 'null' => true],
            'longitude'    => ['type' => 'DOUBLE', 'null' => true],
            'status_sewa'  => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 1],
            'status_aktif' => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 1],
            'foto'         => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'keterangan'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'user_buat'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'user_ubah'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'   => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'   => ['type' => 'TIMESTAMP', 'null' => true]
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('kode');
        $this->forge->addForeignKey('bb_jenis_id', 'bb_jenis', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('bb_lahan_id', 'bb_lahan', 'id', 'CASCADE', 'RESTRICT');
        foreach (['user_buat', 'user_ubah'] as $field) $this->forge->addForeignKey($field, 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('bb');

        // bb_sewa = Sewa Billboard
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'bb_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'konsumen_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'periode'     => ['type' => 'TINYINT', 'constraint' => 2, 'unsigned' => true],
            'tgl_bayar'   => ['type' => 'DATE'],
            'tgl_awal'    => ['type' => 'DATE', 'null' => true],
            'tgl_akhir'   => ['type' => 'DATE', 'null' => true],
            'status'      => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 0],
            'created_at'  => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'  => ['type' => 'TIMESTAMP', 'null' => true]
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('bb_id', 'bb', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('konsumen_id', 'konsumen', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('bb_sewa');

        // bb_bayar = Pembayaran Sewa Billboard
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'bb_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'bb_lahan_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'nomor'       => ['type' => 'VARCHAR', 'constraint' => 10, 'null' => true],
            'biaya'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'periode'     => ['type' => 'TINYINT', 'constraint' => 2, 'unsigned' => true],
            'tgl_bayar'   => ['type' => 'DATE'],
            'tgl_awal'    => ['type' => 'DATE'],
            'tgl_akhir'   => ['type' => 'DATE'],
            'created_at'  => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'  => ['type' => 'TIMESTAMP', 'null' => true]
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('bb_id', 'bb', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('bb_lahan_id', 'bb_lahan', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('bb_bayar');
    }

    public function down()
    {
        foreach (['bb_bayar', 'bb_sewa', 'bb', 'bb_lahan', 'bb_jenis'] as $table) $this->forge->dropTable($table, true);
    }
}
