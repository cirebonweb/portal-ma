<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSharedMaster extends Migration
{
    public function up()
    {
        // konsumen_tipe
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'nama'       => ['type' => 'VARCHAR', 'constraint' => 30],
            'created_at' => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at' => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('nama');
        $this->forge->createTable('konsumen_tipe');

        // konsumen
        $this->forge->addField([
            'id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'konsumen_tipe_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'user_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'nama'             => ['type' => 'VARCHAR', 'constraint' => 100],
            'perusahaan'       => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'alamat'           => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'kota'             => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'whatsapp'         => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'telegram_id'      => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'email'            => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'divisi'           => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 0],
            'created_at'       => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'       => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('divisi');
        $this->forge->addUniqueKey('nama');
        $this->forge->addForeignKey('konsumen_tipe_id', 'konsumen_tipe', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('konsumen');

        // supplier, mitra
        foreach (['supplier', 'mitra'] as $table) {
            $fields = [
                'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'nama'       => ['type' => 'VARCHAR', 'constraint' => 100],
                'perusahaan' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
                'alamat'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'kota'       => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
                'kontak'     => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
                'email'      => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
                'divisi'     => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 0],
                'keterangan' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'created_at' => ['type' => 'TIMESTAMP', 'null' => true],
                'updated_at' => ['type' => 'TIMESTAMP', 'null' => true],
            ];
            $this->forge->addField($fields);
            $this->forge->addKey('id', true);
            $this->forge->addKey('divisi');
            $this->forge->addUniqueKey('nama');
            $this->forge->createTable($table);
        }

        // mesin_tipe
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'nama'       => ['type' => 'VARCHAR', 'constraint' => 30],
            'created_at' => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at' => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('nama');
        $this->forge->createTable('mesin_tipe');

        // mesin
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'mesin_tipe_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'nama'          => ['type' => 'VARCHAR', 'constraint' => 50],
            'divisi'        => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 0],
            'print_area'    => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 0],
            'min_lebar'     => ['type' => 'DECIMAL', 'constraint' => '5,2', 'null' => true],
            'max_lebar'     => ['type' => 'DECIMAL', 'constraint' => '5,2', 'null' => true],
            'min_panjang'   => ['type' => 'DECIMAL', 'constraint' => '5,2', 'null' => true],
            'created_at'    => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'    => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('divisi');
        $this->forge->addUniqueKey('nama');
        $this->forge->addForeignKey('mesin_tipe_id', 'mesin_tipe', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('mesin');
    }

    public function down()
    {
        $this->forge->dropTable('mesin', true);
        $this->forge->dropTable('mesin_tipe', true);
        $this->forge->dropTable('mitra', true);
        $this->forge->dropTable('supplier', true);
        $this->forge->dropTable('konsumen', true);
        $this->forge->dropTable('konsumen_tipe', true);
    }
}
