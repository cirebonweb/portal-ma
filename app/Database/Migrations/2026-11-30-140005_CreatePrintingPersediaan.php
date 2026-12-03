<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePrintingPersediaan extends Migration
{
    public function up()
    {
        // dp_bahan_order
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'supplier_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'tgl_order'    => ['type' => 'DATE'],
            'tgl_terima'   => ['type' => 'DATE', 'null' => true],
            'no_order'     => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'total_qty'    => ['type' => 'MEDIUMINT', 'constraint' => 9, 'unsigned' => true, 'default' => 0],
            'subtotal'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'ongkir'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'diskon'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'total'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'status_order' => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 0],
            'status_stok'  => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 0],
            'keterangan'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'user_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'   => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'   => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('supplier_id', 'supplier', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('dp_bahan_order');

        // dp_bahan_order_isi
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'bahan_order_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'bahan_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'harga_satuan'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'harga_paket'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'qty_paket'      => ['type' => 'SMALLINT', 'constraint' => 6, 'unsigned' => true, 'default' => 0],
            'jumlah'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'keterangan'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'     => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'     => ['type' => 'TIMESTAMP', 'null' => true]
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('bahan_order_id', 'dp_bahan_order', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('bahan_id', 'dp_bahan', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('dp_bahan_order_isi');

        // dp_bahan_stok
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'bahan_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'bahan_order_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'kode'           => ['type' => 'VARCHAR', 'constraint' => 50],
            'masuk'          => ['type' => 'DECIMAL', 'constraint' => '9,2', 'default' => 0],
            'pakai'          => ['type' => 'DECIMAL', 'constraint' => '9,2', 'default' => 0],
            'kondisi'        => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 0],
            'status'         => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 0],
            'keterangan'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'     => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'     => ['type' => 'TIMESTAMP', 'null' => true]
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('kode');
        $this->forge->addForeignKey('bahan_id', 'dp_bahan', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('bahan_order_id', 'dp_bahan_order', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('dp_bahan_stok');

        // dp_material_stok
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'bahan_jenis_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'masuk'          => ['type' => 'MEDIUMINT', 'constraint' => 9, 'unsigned' => true, 'default' => 0],
            'pakai'          => ['type' => 'MEDIUMINT', 'constraint' => 9, 'unsigned' => true, 'default' => 0],
            'status'         => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 0],
            'keterangan'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'     => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'     => ['type' => 'TIMESTAMP', 'null' => true]
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('bahan_jenis_id');
        $this->forge->addForeignKey('bahan_jenis_id', 'dp_bahan_jenis', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('dp_material_stok');

        // dp_stok_koreksi
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'jenis_stok'  => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 0],
            'stok_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'qty_sebelum' => ['type' => 'DECIMAL', 'constraint' => '9,2', 'default' => 0],
            'qty_sesudah' => ['type' => 'DECIMAL', 'constraint' => '9,2', 'default' => 0],
            'alasan'      => ['type' => 'VARCHAR', 'constraint' => 255],
            'user_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'created_at'  => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'  => ['type' => 'TIMESTAMP', 'null' => true]
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('dp_stok_koreksi');
    }

    public function down()
    {
        foreach (['dp_stok_koreksi', 'dp_material_stok', 'dp_bahan_stok', 'dp_bahan_order_isi', 'dp_bahan_order'] as $table) $this->forge->dropTable($table, true);
    }
}
