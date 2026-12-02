<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

final class AddPrintingRefundBasis extends Migration
{
    public function up(): void
    {
        $this->verifyTarget();
        $this->sql('CREATE TABLE dp_nota_refund_dasar (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            nota_id INT UNSIGNED NOT NULL,
            total_sebelum INT UNSIGNED NOT NULL,
            total_sesudah INT UNSIGNED NOT NULL,
            bayar_saat_edit BIGINT NOT NULL,
            nominal INT UNSIGNED NOT NULL,
            user_id INT UNSIGNED NOT NULL,
            created_at TIMESTAMP NOT NULL,
            UNIQUE KEY uq_refund_dasar_nota (nota_id,id),
            CONSTRAINT fk_refund_dasar_nota FOREIGN KEY (nota_id) REFERENCES dp_nota(id) ON DELETE RESTRICT,
            CONSTRAINT fk_refund_dasar_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
            CONSTRAINT ck_refund_dasar_nominal CHECK (nominal > 0 AND total_sesudah < total_sebelum
                AND nominal = GREATEST(0,CAST(bayar_saat_edit AS DECIMAL(21,0))-total_sesudah)
                    -GREATEST(0,CAST(bayar_saat_edit AS DECIMAL(21,0))-total_sebelum))
        ) ENGINE=InnoDB');
        try {
            $this->sql('ALTER TABLE dp_nota_refund ADD dasar_id INT UNSIGNED NULL,
                ADD INDEX ix_refund_nota_dasar (nota_id,dasar_id),
                ADD CONSTRAINT fk_refund_nota_dasar FOREIGN KEY (nota_id,dasar_id) REFERENCES dp_nota_refund_dasar(nota_id,id) ON DELETE RESTRICT');
        } catch (\Throwable $e) {
            $this->sql('DROP TABLE dp_nota_refund_dasar');
            throw $e;
        }
    }

    public function down(): void
    {
        $this->verifyTarget();
        if ($this->sql('SELECT id FROM dp_nota_refund_dasar LIMIT 1')->getRow()) {
            throw new RuntimeException('Rollback dasar refund ditolak: histori sudah tercatat.');
        }
        // InnoDB can replace the original implicit nota_id index with the composite index.
        // Drop the new FK first, then use an explicit replacement index if needed.
        $this->sql('ALTER TABLE dp_nota_refund DROP FOREIGN KEY fk_refund_nota_dasar');
        if (!$this->sql("SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE()
            AND TABLE_NAME='dp_nota_refund' AND COLUMN_NAME='nota_id' AND SEQ_IN_INDEX=1 AND INDEX_NAME<>'ix_refund_nota_dasar' LIMIT 1")->getRow()) {
            $this->sql('ALTER TABLE dp_nota_refund ADD INDEX ix_refund_nota (nota_id)');
        }
        $this->sql('ALTER TABLE dp_nota_refund DROP INDEX ix_refund_nota_dasar, DROP COLUMN dasar_id');
        $this->sql('DROP TABLE dp_nota_refund_dasar');
    }

    private function verifyTarget(): void
    {
        $target = $this->sql('SELECT DATABASE() AS target')->getRow()->target;
        if (!in_array($target, ['portal_ma_test', 'portal_ma_test_fresh', 'portal_ma'], true) || $target !== $this->db->getDatabase()) {
            throw new RuntimeException('Target migration dasar refund tidak cocok.');
        }
    }

    private function sql(string $sql): mixed
    {
        $result = $this->db->query($sql);
        if ($result === false) throw new RuntimeException('DDL dasar refund gagal: ' . $this->db->error()['message']);
        return $result;
    }
}