<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

final class AddPrintingOfferItemSnapshot extends Migration
{
    public function up(): void
    {
        $this->verify();
        $this->execute('ALTER TABLE dp_penawaran_isi
            ADD kategori_snapshot TINYINT(1) UNSIGNED NULL,
            ADD rumus_snapshot TINYINT(1) UNSIGNED NULL,
            ADD CONSTRAINT ck_penawaran_snapshot CHECK (
                (kategori_snapshot IS NULL AND rumus_snapshot IS NULL) OR
                (kategori_snapshot IS NOT NULL AND rumus_snapshot IS NOT NULL AND kategori_snapshot IN (0,1) AND rumus_snapshot IN (0,1)))');
    }

    public function down(): void
    {
        $this->verify();
        if ($this->db->query('SELECT id FROM dp_penawaran_isi WHERE kategori_snapshot IS NOT NULL OR rumus_snapshot IS NOT NULL LIMIT 1')->getRow()) {
            throw new RuntimeException('Rollback ditolak: snapshot Penawaran sudah tercatat.');
        }
        $this->execute('ALTER TABLE dp_penawaran_isi DROP CONSTRAINT ck_penawaran_snapshot, DROP COLUMN kategori_snapshot, DROP COLUMN rumus_snapshot');
    }

    private function verify(): void
    {
        $target = $this->db->query('SELECT DATABASE() AS target')->getRow()->target;
        if ($target !== $this->db->getDatabase() || !in_array($target, ['portal_ma', 'portal_ma_test', 'portal_ma_test_fresh'], true)) {
            throw new RuntimeException('Target migration snapshot Penawaran tidak cocok.');
        }
    }

    private function execute(string $sql): void
    {
        if (!$this->db->query($sql)) throw new RuntimeException('DDL snapshot Penawaran gagal.');
    }
}