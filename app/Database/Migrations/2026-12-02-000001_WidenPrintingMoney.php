<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class WidenPrintingMoney extends Migration
{
    private const COLUMNS = [
        'dp_nota' => ['bayar' => [false, false], 'legacy_bayar' => [false, false]],
        'dp_laporan' => [
            'pemasukan' => [true, false], 'pengeluaran' => [true, false],
            'pendapatan' => [false, false], 'tunai' => [false, false],
            'transfer' => [false, false], 'qris' => [false, false],
            'nominal_setor_otomatis' => [false, false], 'nominal_setor_aktual' => [true, true],
            'selisih_setor' => [false, false],
        ],
    ];

    public function up(): void { $this->change(true); }
    public function down(): void { $this->change(false); }

    private function change(bool $wide): void
    {
        // Preflight all rollback columns before executing any DDL.
        if (!$wide) {
            foreach (self::COLUMNS as $table => $columns) {
                foreach ($columns as $column => [$unsigned]) {
                    [$min, $max] = $unsigned ? ['0', '4294967295'] : ['-2147483648', '2147483647'];
                    if ($this->sql("SELECT 1 FROM `$table` WHERE `$column` NOT BETWEEN $min AND $max LIMIT 1")->getRow()) {
                        throw new \RuntimeException("Rollback kapasitas ditolak: $table.$column tidak muat pada INT.");
                    }
                }
            }
        }
        $statements = [];
        foreach (['nota_saldo', 'laporan_agregat'] as $asset) {
            $path = ROOTPATH . 'sql/trg_dp_' . $asset . ($wide ? '_v2' : '') . '.sql';
            $content = file_get_contents($path);
            if ($content === false) throw new \RuntimeException("Aset tidak dapat dibaca: $path");
            array_push($statements, ...array_filter(array_map('trim', explode('$$', $content))));
        }
        $original = $this->sql('SELECT @@SESSION.sql_mode AS mode')->getRow()->mode;
        $strict = implode(',', array_unique(array_filter([...explode(',', $original), 'STRICT_ALL_TABLES'])));
        try {
            $this->sql('SET SESSION sql_mode = ?', [$strict]);
            foreach (self::COLUMNS as $table => $columns) {
                $type = $wide ? 'BIGINT' : 'INT';
                $clauses = [];
                foreach ($columns as $column => [$unsigned, $nullable]) {
                    $clauses[] = "MODIFY `$column` $type" . ($unsigned ? ' UNSIGNED' : '') . ($nullable ? ' NULL DEFAULT NULL' : ' NOT NULL DEFAULT 0');
                }
                $this->sql("ALTER TABLE `$table` " . implode(', ', $clauses));
            }
            if (!$wide) $this->sql('SET SESSION sql_mode = ?', [$original]);
            foreach ($statements as $statement) $this->sql($statement);
        } finally {
            $this->sql('SET SESSION sql_mode = ?', [$original]);
        }
    }

    private function sql(string $sql, array $binds = []): mixed
    {
        $result = $this->db->query($sql, $binds);
        if ($result === false) throw new \RuntimeException('Migration kapasitas gagal: ' . ($this->db->error()['message'] ?? 'unknown'));
        return $result;
    }
}