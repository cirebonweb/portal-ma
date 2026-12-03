<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePrintingTriggers extends Migration
{
    private const FILES = [
        'trg_dp_nota_saldo.sql',
        'trg_dp_laporan_agregat.sql',
    ];

    public function up()
    {
        foreach (self::FILES as $file) {
            foreach ($this->statements(ROOTPATH . 'sql' . DIRECTORY_SEPARATOR . $file) as $sql) {
                if ($this->db->query($sql) === false) {
                    throw new \RuntimeException('Gagal memasang trigger ' . $file . ': ' . ($this->db->error()['message'] ?? 'unknown error'));
                }
            }
        }
    }

    public function down()
    {
        foreach (self::FILES as $file) {
            foreach ($this->statements(ROOTPATH . 'sql' . DIRECTORY_SEPARATOR . $file) as $sql) {
                if (preg_match('/CREATE\s+TRIGGER\s+`?(\w+)`?/i', $sql, $match)) {
                    $this->db->query('DROP TRIGGER IF EXISTS `' . $match[1] . '`');
                }
            }
        }
    }

    private function statements(string $path): array
    {
        $content = file_get_contents($path);
        if ($content === false) {
            throw new \RuntimeException('Aset trigger tidak dapat dibaca: ' . $path);
        }

        return array_values(array_filter(array_map('trim', explode('$$', $content))));
    }
}
