<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePrintingProduksi extends Migration
{
    public function up()
    {
        // dp_cetak
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'mesin_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'bahan_stok_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'bahan_sisa_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'kode'          => ['type' => 'VARCHAR', 'constraint' => 20],
            'lebar'         => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 0],
            'panjang'       => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 0],
            'luas'          => ['type' => 'DECIMAL', 'constraint' => '9,2', 'default' => 0],
            'lokasi'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'status'        => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 1],
            'is_cetak'      => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 0],
            'keterangan'    => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'user_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'    => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'    => ['type' => 'TIMESTAMP', 'null' => true]
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('kode');
        $this->forge->addForeignKey('mesin_id', 'mesin', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('bahan_stok_id', 'dp_bahan_stok', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('dp_cetak');

        // dp_cetak_isi
        $this->forge->addField([
            'cetak_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'nota_isi_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true]
        ]);
        $this->forge->addKey(['cetak_id', 'nota_isi_id'], true);
        $this->forge->addForeignKey('cetak_id', 'dp_cetak', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('nota_isi_id', 'dp_nota_isi', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('dp_cetak_isi');

        // dp_bahan_sisa
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'cetak_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'bahan_stok_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'lebar'         => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 0],
            'panjang'       => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 0],
            'luas'          => ['type' => 'DECIMAL', 'constraint' => '9,2', 'default' => 0],
            'status'        => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 0],
            'keterangan'    => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'    => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'    => ['type' => 'TIMESTAMP', 'null' => true]
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('cetak_id');
        $this->forge->addForeignKey('cetak_id', 'dp_cetak', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('bahan_stok_id', 'dp_bahan_stok', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('dp_bahan_sisa');

        // dp_bahan_limbah
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'cetak_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'bahan_stok_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'lebar'         => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 0],
            'panjang'       => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 0],
            'luas'          => ['type' => 'DECIMAL', 'constraint' => '9,2', 'default' => 0],
            'keterangan'    => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'user_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'    => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'    => ['type' => 'TIMESTAMP', 'null' => true]
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('cetak_id');
        $this->forge->addForeignKey('cetak_id', 'dp_cetak', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('bahan_stok_id', 'dp_bahan_stok', 'id', 'CASCADE', 'SET NULL');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('dp_bahan_limbah');

        $this->db->query('ALTER TABLE `dp_cetak` ADD CONSTRAINT `fk_dp_cetak_bahan_sisa` FOREIGN KEY (`bahan_sisa_id`) REFERENCES `dp_bahan_sisa`(`id`) ON UPDATE CASCADE ON DELETE SET NULL');
    }

    public function down()
    {
        try {
            $this->db->query('ALTER TABLE `dp_cetak` DROP FOREIGN KEY `fk_dp_cetak_bahan_sisa`');
        } catch (\Throwable $e) {
        }
        foreach (['dp_bahan_limbah', 'dp_bahan_sisa', 'dp_cetak_isi', 'dp_cetak'] as $table) $this->forge->dropTable($table, true);
    }
}
