<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

final class AddPrintingOfferDiscountValidation extends Migration
{
    public function up(): void
    {
        $this->verifyTarget();
        $this->execute('ALTER TABLE dp_penawaran
            ADD diskon_validasi_user_id INT(11) UNSIGNED NULL,
            ADD diskon_validasi_at DATETIME NULL,
            ADD CONSTRAINT fk_penawaran_diskon_validator FOREIGN KEY (diskon_validasi_user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE RESTRICT,
            ADD CONSTRAINT ck_penawaran_diskon_validator CHECK ((diskon_validasi_user_id IS NULL) = (diskon_validasi_at IS NULL))');
    }

    public function down(): void
    {
        $this->verifyTarget();
        if ($this->db->query('SELECT id FROM dp_penawaran WHERE diskon_validasi_user_id IS NOT NULL OR diskon_validasi_at IS NOT NULL LIMIT 1')->getRow()) {
            throw new RuntimeException('Rollback ditolak: validasi H07 Penawaran sudah tercatat.');
        }
        $this->execute('ALTER TABLE dp_penawaran DROP FOREIGN KEY fk_penawaran_diskon_validator,
            DROP CONSTRAINT ck_penawaran_diskon_validator, DROP COLUMN diskon_validasi_user_id, DROP COLUMN diskon_validasi_at');
    }

    private function verifyTarget(): void
    {
        $target = $this->db->query('SELECT DATABASE() AS target')->getRow()->target;
        if ($target !== $this->db->getDatabase() || !in_array($target, ['portal_ma', 'portal_ma_test', 'portal_ma_test_fresh'], true)) {
            throw new RuntimeException('Target migration H07 Penawaran tidak cocok.');
        }
    }

    private function execute(string $sql): void
    {
        if (!$this->db->query($sql)) throw new RuntimeException('DDL H07 Penawaran gagal.');
    }
}