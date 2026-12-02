<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use RuntimeException;

final class PrintingReadSnapshot
{
    public static function read(BaseConnection $db, callable $read): mixed
    {
        if (!$db->query('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ, READ ONLY') || !$db->transBegin()) {
            throw new RuntimeException('Snapshot transaksi tidak tersedia.');
        }
        $committed = false;
        try {
            $result = $read();
            if (!$db->transStatus() || !$db->transCommit()) throw new RuntimeException('Snapshot transaksi tidak tersedia.');
            $committed = true;
            return $result;
        } finally {
            if (!$committed) $db->transRollback();
        }
    }
}