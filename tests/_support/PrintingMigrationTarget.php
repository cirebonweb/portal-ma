<?php

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\MigrationRunner;

final class PrintingMigrationTarget
{
    public static function verify(BaseConnection $db, string $expected): void
    {
        if (!in_array($expected, ['portal_ma', 'portal_ma_test', 'portal_ma_test_fresh'], true)
            || $db->query('SELECT DATABASE() AS target')->getRow()->target !== $expected) {
            throw new RuntimeException('Target aktual tidak cocok; tidak menjalankan DDL.');
        }
    }

    public static function runner(BaseConnection $db, string $expected): MigrationRunner
    {
        self::verify($db, $expected);
        // These vendor migrations otherwise choose a separate connection in testing.
        config('Settings')->database['group'] = null;
        config('Auth')->DBGroup = null;
        return new class(config('Migrations'), $db) extends MigrationRunner {
            public function findMigrations(): array
            {
                return array_filter(parent::findMigrations(), static fn ($m) => $m->namespace !== 'Tests\\Support');
            }
        };
    }

    public static function connect(string $target): BaseConnection
    {
        if (!in_array($target, ['portal_ma_test', 'portal_ma_test_fresh'], true)) throw new InvalidArgumentException('Runner otomatis hanya untuk database test.');
        $db = \Config\Database::connect(array_replace(config('Database')->default, [
            'hostname' => getenv('PORTAL_TEST_DB_HOST') ?: '127.0.0.1',
            'port' => (int) (getenv('PORTAL_TEST_DB_PORT') ?: 3306),
            'username' => getenv('PORTAL_TEST_DB_USER') ?: 'root',
            'password' => getenv('PORTAL_TEST_DB_PASSWORD') ?: '',
            'database' => $target, 'DBDriver' => 'MySQLi', 'DBPrefix' => '', 'strictOn' => true, 'pConnect' => false,
        ]), false);
        self::verify($db, $target);
        return $db;
    }
}