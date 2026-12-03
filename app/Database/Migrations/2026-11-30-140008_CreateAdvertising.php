<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateAdvertising extends Migration
{
    public function up()
    {
        // adv_produk
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'kategori'   => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 0],
            'nama'       => ['type' => 'VARCHAR', 'constraint' => 100],
            'harga'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'status'     => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 1],
            'created_at' => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at' => ['type' => 'TIMESTAMP', 'null' => true]
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('nama');
        $this->forge->createTable('adv_produk');

        // adv_bahan
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'nama'       => ['type' => 'VARCHAR', 'constraint' => 100],
            'satuan'     => ['type' => 'VARCHAR', 'constraint' => 20],
            'stok'       => ['type' => 'DECIMAL', 'constraint' => '9,2', 'default' => 0],
            'created_at' => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at' => ['type' => 'TIMESTAMP', 'null' => true]
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('nama');
        $this->forge->createTable('adv_bahan');

        // adv_order
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'konsumen_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'no_order'    => ['type' => 'VARCHAR', 'constraint' => 20],
            'tgl_order'   => ['type' => 'DATE'],
            'total'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'status'      => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 0],
            'keterangan'  => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'user_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'  => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'  => ['type' => 'TIMESTAMP', 'null' => true]
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('no_order');
        $this->forge->addForeignKey('konsumen_id', 'konsumen', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('adv_order');

        // adv_order_isi
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'order_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'produk_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'qty'        => ['type' => 'DECIMAL', 'constraint' => '9,2', 'default' => 1],
            'harga'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'jumlah'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'created_at' => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at' => ['type' => 'TIMESTAMP', 'null' => true]
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('order_id', 'adv_order', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('produk_id', 'adv_produk', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('adv_order_isi');

        // adv_bayar
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'order_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'metode_bayar' => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true],
            'uang_bayar'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'tgl_bayar'    => ['type' => 'DATE'],
            'user_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'   => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'   => ['type' => 'TIMESTAMP', 'null' => true]
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('order_id', 'adv_order', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('adv_bayar');
    }

    public function down()
    {
        foreach (['adv_bayar', 'adv_order_isi', 'adv_order', 'adv_bahan', 'adv_produk'] as $table) $this->forge->dropTable($table, true);
    }
}
