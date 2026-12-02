<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use DomainException;
use RuntimeException;

final class PrintingNumberAllocator
{
    /** Caller owns the same database transaction as the document insert. */
    public static function next(BaseConnection $db, string $code): string
    {
        $prefix = match ($code) { 'nota' => '', 'spb' => 'SPB-', 'penawaran' => 'PNW-' };
        if (!$db->query('INSERT INTO dp_nomor_urut(kode,nomor_terakhir) VALUES(?,0) ON DUPLICATE KEY UPDATE kode=VALUES(kode)', [$code])) {
            throw new RuntimeException('Allocator tidak tersedia.');
        }
        $last = (int) $db->query('SELECT nomor_terakhir FROM dp_nomor_urut WHERE kode=? FOR UPDATE', [$code])->getRow()->nomor_terakhir;
        if ($last >= 4294967295) throw new DomainException('Kapasitas nomor ' . $code . ' habis.');
        $next = $last + 1;
        if (!$db->table('dp_nomor_urut')->where('kode', $code)->update(['nomor_terakhir' => $next, 'updated_at' => date('Y-m-d H:i:s')])) {
            throw new RuntimeException('Allocator gagal diperbarui.');
        }
        return $prefix . str_pad((string) $next, 5, '0', STR_PAD_LEFT);
    }
}