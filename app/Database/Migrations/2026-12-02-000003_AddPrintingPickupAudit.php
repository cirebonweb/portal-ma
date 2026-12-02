<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

final class AddPrintingPickupAudit extends Migration
{
    public function up(): void
    {
        $this->target();
        if ($this->sql('SELECT no_spb FROM dp_pengambilan WHERE no_spb IS NOT NULL GROUP BY no_spb HAVING COUNT(*)>1 LIMIT 1')->getRow()) {
            throw new RuntimeException('Nomor SPB duplikat; rekonsiliasi sebelum migration.');
        }
        if ($this->sql('SELECT p.id FROM dp_pengambilan p LEFT JOIN dp_pengambilan_isi d ON d.pengambilan_id=p.id
            LEFT JOIN dp_nota_isi i ON i.id=d.nota_isi_id
            WHERE i.id IS NULL OR i.nota_id<>p.nota_id OR i.kategori_snapshot<>0 OR d.qty<=0
            OR NOT ((p.mode=0 AND p.no_spb IS NULL) OR (p.mode=1 AND p.no_spb IS NOT NULL)) LIMIT 1')->getRow()
            || $this->sql('SELECT i.id FROM dp_nota_isi i JOIN dp_nota n ON n.id=i.nota_id
                JOIN dp_pengambilan_isi d ON d.nota_isi_id=i.id GROUP BY i.id,i.qty_diambil,i.qty,n.is_legacy
                HAVING SUM(d.qty)>i.qty_diambil OR i.qty_diambil>i.qty OR (n.is_legacy=0 AND SUM(d.qty)<>i.qty_diambil) LIMIT 1')->getRow()) {
            throw new RuntimeException('Histori pengambilan tidak konsisten; rekonsiliasi sebelum migration.');
        }
        $highest = (int) $this->sql("SELECT COALESCE(MAX(CAST(SUBSTRING(no_spb,5) AS UNSIGNED)),0) AS n FROM dp_pengambilan WHERE no_spb REGEXP '^SPB-[0-9]{5,10}$'")->getRow()->n;
        $last = (int) ($this->sql("SELECT nomor_terakhir FROM dp_nomor_urut WHERE kode='spb'")->getRow()->nomor_terakhir ?? 0);
        if ($highest > $last) throw new RuntimeException('Allocator SPB di bawah nomor historis; rekonsiliasi sebelum migration.');
        $this->sql('CREATE TABLE dp_pengambilan_log (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            pengambilan_id INT UNSIGNED NOT NULL, user_id INT UNSIGNED NOT NULL,
            aksi VARCHAR(10) NOT NULL, alasan VARCHAR(255) NOT NULL,
            sebelum LONGTEXT NOT NULL CHECK (JSON_VALID(sebelum)), sesudah LONGTEXT NOT NULL CHECK (JSON_VALID(sesudah)),
            created_at DATETIME NOT NULL,
            KEY ix_pengambilan_log (pengambilan_id,id),
            CONSTRAINT fk_pengambilan_log_pengambilan FOREIGN KEY (pengambilan_id) REFERENCES dp_pengambilan(id) ON DELETE RESTRICT,
            CONSTRAINT fk_pengambilan_log_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
        ) ENGINE=InnoDB');
        try {
            $this->sql('ALTER TABLE dp_pengambilan ADD batal_at DATETIME NULL, ADD UNIQUE KEY uq_pengambilan_spb (no_spb), DROP KEY no_spb');
        } catch (\Throwable $e) {
            $this->sql('DROP TABLE dp_pengambilan_log');
            throw $e;
        }
    }

    public function down(): void
    {
        $this->target();
        if ($this->sql('SELECT id FROM dp_pengambilan_log LIMIT 1')->getRow()
            || $this->sql('SELECT id FROM dp_pengambilan WHERE batal_at IS NOT NULL OR no_spb IS NOT NULL LIMIT 1')->getRow()) {
            throw new RuntimeException('Rollback ditolak: histori koreksi atau SPB sudah tercatat.');
        }
        $this->sql('ALTER TABLE dp_pengambilan DROP COLUMN batal_at, DROP KEY uq_pengambilan_spb, ADD KEY no_spb (no_spb)');
        $this->sql('DROP TABLE dp_pengambilan_log');
    }

    private function target(): void
    {
        $target = $this->sql('SELECT DATABASE() AS target')->getRow()->target;
        if ($target !== $this->db->getDatabase() || !in_array($target, ['portal_ma', 'portal_ma_test', 'portal_ma_test_fresh'], true)) {
            throw new RuntimeException('Target migration pengambilan tidak cocok.');
        }
    }

    private function sql(string $sql): mixed
    {
        $result = $this->db->query($sql);
        if ($result === false) throw new RuntimeException('DDL pengambilan gagal: ' . $this->db->error()['message']);
        return $result;
    }
}