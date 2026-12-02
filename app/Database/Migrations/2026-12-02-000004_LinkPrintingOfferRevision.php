<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

final class LinkPrintingOfferRevision extends Migration
{
    public function up(): void
    {
        $this->target();
        $this->sql('ALTER TABLE dp_penawaran ADD menggantikan_id INT UNSIGNED NULL,
            ADD UNIQUE KEY uq_penawaran_pengganti (menggantikan_id),
            ADD CONSTRAINT fk_penawaran_pengganti FOREIGN KEY (menggantikan_id) REFERENCES dp_penawaran(id) ON DELETE RESTRICT');
    }

    public function down(): void
    {
        $this->target();
        if ($this->sql('SELECT id FROM dp_penawaran WHERE menggantikan_id IS NOT NULL LIMIT 1')->getRow()) {
            throw new RuntimeException('Rollback ditolak: histori revisi Penawaran sudah tercatat.');
        }
        $this->sql('ALTER TABLE dp_penawaran DROP FOREIGN KEY fk_penawaran_pengganti');
        $this->sql('ALTER TABLE dp_penawaran DROP KEY uq_penawaran_pengganti, DROP COLUMN menggantikan_id');
    }

    private function target(): void
    {
        $target = $this->sql('SELECT DATABASE() AS target')->getRow()->target;
        if ($target !== $this->db->getDatabase() || !in_array($target, ['portal_ma', 'portal_ma_test', 'portal_ma_test_fresh'], true)) {
            throw new RuntimeException('Target migration revisi Penawaran tidak cocok.');
        }
    }

    private function sql(string $sql): mixed
    {
        $result = $this->db->query($sql);
        if ($result === false) throw new RuntimeException('DDL revisi Penawaran gagal: ' . $this->db->error()['message']);
        return $result;
    }
}