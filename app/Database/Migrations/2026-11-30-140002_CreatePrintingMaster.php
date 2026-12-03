<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePrintingMaster extends Migration
{
    public function up()
    {
        // dp_bahan_jenis
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'kategori'   => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 0],
            'kode'       => ['type' => 'VARCHAR', 'constraint' => 30],
            'nama'       => ['type' => 'VARCHAR', 'constraint' => 100],
            'gsm'        => ['type' => 'SMALLINT', 'constraint' => 6, 'unsigned' => true, 'default' => 0],
            'rumus'      => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 0],
            'created_at' => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at' => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('kategori');
        $this->forge->addKey('nama');
        $this->forge->addUniqueKey('kode');
        $this->forge->createTable('dp_bahan_jenis');

        // dp_bahan_jenis_mesin_tipe
        $this->forge->addField([
            'bahan_jenis_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'mesin_tipe_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
        ]);
        $this->forge->addKey(['bahan_jenis_id', 'mesin_tipe_id'], true);
        $this->forge->addForeignKey('bahan_jenis_id', 'dp_bahan_jenis', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('mesin_tipe_id', 'mesin_tipe', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('dp_bahan_jenis_mesin_tipe');

        // dp_bahan
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'bahan_jenis_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'kode'           => ['type' => 'VARCHAR', 'constraint' => 50],
            'nama'           => ['type' => 'VARCHAR', 'constraint' => 100],
            'lebar'          => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 0],
            'panjang'        => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 0],
            'isi_paket'      => ['type' => 'DECIMAL', 'constraint' => '8,2', 'default' => 1],
            'satuan_1'       => ['type' => 'VARCHAR', 'constraint' => 10],
            'satuan_2'       => ['type' => 'VARCHAR', 'constraint' => 10, 'null' => true],
            'created_at'     => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'     => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('nama');
        $this->forge->addUniqueKey('kode');
        $this->forge->addForeignKey('bahan_jenis_id', 'dp_bahan_jenis', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('dp_bahan');

        // dp_finishing
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'nama'       => ['type' => 'VARCHAR', 'constraint' => 100],
            'status'     => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 1],
            'created_at' => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at' => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('nama');
        $this->forge->createTable('dp_finishing');

        // dp_produk
        $this->forge->addField([
            'id'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'kategori'          => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 0],
            'nama'              => ['type' => 'VARCHAR', 'constraint' => 100],
            'bahan_jenis_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'material_jenis_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'lebar'             => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 0],
            'panjang'           => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 0],
            'rumus'             => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 0],
            'hpp'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'harga'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'promo'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'promo_awal'        => ['type' => 'DATE', 'null' => true],
            'promo_akhir'       => ['type' => 'DATE', 'null' => true],
            'unggulan'          => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 0],
            'status'            => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 1],
            'created_at'        => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'        => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['status', 'kategori']);
        $this->forge->addKey(['promo_awal', 'promo_akhir']);
        $this->forge->addUniqueKey('nama');
        $this->forge->addForeignKey('bahan_jenis_id', 'dp_bahan_jenis', 'id', 'CASCADE', 'SET NULL');
        $this->forge->addForeignKey('material_jenis_id', 'dp_bahan_jenis', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('dp_produk');

        $this->createPriceTable('dp_harga_tipe', 'konsumen_tipe_id', 'konsumen_tipe');
        $this->createPriceTable('dp_harga_khusus', 'konsumen_id', 'konsumen');
    }

    // dp_harga_tipe, dp_harga_khusus
    private function createPriceTable(string $table, string $owner, string $ownerTable): void
    {
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            $owner       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'produk_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'harga'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'created_at' => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at' => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey([$owner, 'produk_id']);
        $this->forge->addForeignKey($owner, $ownerTable, 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('produk_id', 'dp_produk', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable($table);
    }

    public function down()
    {
        $this->forge->dropTable('dp_harga_khusus', true);
        $this->forge->dropTable('dp_harga_tipe', true);
        $this->forge->dropTable('dp_produk', true);
        $this->forge->dropTable('dp_finishing', true);
        $this->forge->dropTable('dp_bahan', true);
        $this->forge->dropTable('dp_bahan_jenis_mesin_tipe', true);
        $this->forge->dropTable('dp_bahan_jenis', true);
    }
}
