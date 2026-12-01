<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Shield\Entities\User;
use App\Models\PrintingReportModel;

final class PrintingReportService
{
    public const STATUS = ['Terbuka', 'Diserahkan', 'Terkunci'];
    public const SHIFT = ['Legacy', 'Shift 1', 'Shift 2'];
    public const PERMISSIONS = ['serah' => 'h15', 'terima' => 'h16', 'tahu' => 'h17', 'buka' => 'h18'];
    private const STAGES = ['serah' => [0], 'terima' => [1], 'tahu' => [1, 2], 'buka' => [1, 2]];
    private const PEOPLE = ['user_serah', 'user_terima', 'user_tahu', 'terkunci_oleh'];
    private const TIMES = ['diserahkan_at', 'diterima_at', 'diketahui_at', 'terkunci_at'];

    public function __construct(private BaseConnection $db, private PrintingAccess $access = new PrintingAccess()) {}

    public static function eligible(array $report, string $action): bool
    {
        return (int) $report['is_legacy'] === 0 && in_array((int) $report['shift'], [1, 2], true)
            && in_array((int) $report['status'], self::STAGES[$action] ?? [], true)
            && ($action !== 'tahu' || $report['diketahui_at'] === null);
    }

    public static function deposit(mixed $value, string $expected, mixed $reason): array
    {
        if (str_starts_with($expected, '-')) throw new \DomainException('Tunai neto negatif; lakukan rekonsiliasi kas sebelum setoran.');
        if (!is_string($value) || !preg_match('/\A[0-9]{1,19}\z/', $value)) throw new \DomainException('Setoran aktual harus berupa bilangan bulat nonnegatif.');
        $value = ltrim($value, '0') ?: '0';
        if (strlen($value) === 19 && strcmp($value, '9223372036854775807') > 0) throw new \DomainException('Setoran aktual melampaui kapasitas.');
        return ['nominal_setor_aktual' => $value, 'alasan_selisih' => self::reason($reason, $value !== $expected)];
    }

    public function apply(int $id, string $action, array $data, User $actor): void
    {
        if (!isset(self::PERMISSIONS[$action]) || !$this->access->allows('printing.' . self::PERMISSIONS[$action], $actor)) {
            throw new \DomainException('Aksi laporan tidak diizinkan.');
        }
        if (!$this->db->transBegin()) throw new \RuntimeException('Transaksi laporan gagal dimulai.');
        $committed = false;
        try {
            // Do not lock nota or children here: 9E acquires nota -> laporan -> children.
            $result = $this->db->query('SELECT * FROM dp_laporan WHERE id=? FOR UPDATE', [$id]);
            if ($result === false) throw new \RuntimeException('Pembacaan laporan gagal.');
            $report = $result->getRowArray();
            if (!$report || !self::eligible($report, $action)) throw new \DomainException('Aksi tidak tersedia pada status atau jenis laporan ini. Muat ulang laporan.');
            $revision = $data['revision'] ?? null;
            if (!is_string($revision) || !hash_equals((new PrintingReportModel($this->db))->currentRevision($report), $revision)) {
                throw new \DomainException('Isi atau siklus laporan berubah. Muat ulang laporan sebelum melanjutkan.');
            }
            if ($action === 'terima' && (str_starts_with((string) $report['nominal_setor_otomatis'], '-') || $report['nominal_setor_aktual'] === null)) {
                throw new \DomainException('Setoran belum valid; lakukan rekonsiliasi kas.');
            }
            $now = date('Y-m-d H:i:s');
            $user = $actor->id;
            $before = (int) $report['status'];
            $reason = null;
            $update = match ($action) {
                'serah' => ['status' => 1, 'user_serah' => $user, 'diserahkan_at' => $now]
                    + self::deposit($data['nominal_setor_aktual'] ?? null, (string) $report['nominal_setor_otomatis'], $data['alasan'] ?? null),
                'terima' => ['status' => 2, 'user_terima' => $user, 'diterima_at' => $now, 'terkunci_oleh' => $user, 'terkunci_at' => $now],
                'tahu' => ['user_tahu' => $user, 'diketahui_at' => $now],
                'buka' => ['status' => 0, 'nominal_setor_aktual' => null, 'alasan_selisih' => null]
                    + array_fill_keys([...self::PEOPLE, ...self::TIMES], null),
            };
            $after = $update['status'] ?? $before;
            $log = ['laporan_id' => $id, 'user_id' => $user, 'status_sebelum' => $before, 'status_sesudah' => $after, 'created_at' => $now];
            if ($action === 'buka') {
                $reason = self::reason($data['alasan'] ?? null, true);
                // One field per entry: preserves even a full 255-character reason verbatim.
                foreach (['nominal_setor_otomatis', 'nominal_setor_aktual', 'selisih_setor', 'alasan_selisih', ...self::PEOPLE, ...self::TIMES] as $field) {
                    $this->log($log, 'lama_' . $field, $report[$field] === null ? null : (string) $report[$field]);
                }
            }
            if (!$this->db->table('dp_laporan')->where('id', $id)->update($update + ['user_ubah' => $user, 'updated_at' => $now])) {
                throw new \RuntimeException('Pembaruan laporan gagal.');
            }
            $this->log($log, $action, $reason);
            if (!$this->db->transStatus() || !$this->db->transCommit()) throw new \RuntimeException('Commit laporan tidak dikonfirmasi.');
            $committed = true;
        } finally {
            if (!$committed) $this->db->transRollback();
        }
    }

    private static function reason(mixed $reason, bool $required): ?string
    {
        if ($reason === null) $reason = '';
        if (!is_string($reason) || !mb_check_encoding($reason, 'UTF-8') || mb_strlen($reason) > 255) throw new \DomainException('Alasan maksimal 255 karakter.');
        $reason = trim($reason);
        if ($required && $reason === '') throw new \DomainException('Alasan wajib diisi.');
        return $reason === '' ? null : $reason;
    }

    private function log(array $data, string $action, ?string $note): void
    {
        if (!$this->db->table('dp_laporan_log')->insert($data + ['aksi' => $action, 'catatan' => $note])) {
            throw new \RuntimeException('Penyimpanan log laporan gagal.');
        }
    }
}