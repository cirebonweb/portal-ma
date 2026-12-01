<?php

use App\Libraries\PrintingReportService as Report;
use PHPUnit\Framework\TestCase;

final class PrintingReportTest extends TestCase
{
    public function testExactDepositAboveJavascriptSafeInteger(): void
    {
        self::assertSame(['nominal_setor_aktual' => '9007199254740993', 'alasan_selisih' => null], Report::deposit('9007199254740993', '9007199254740993', null));
        self::assertSame('9223372036854775807', Report::deposit('9223372036854775807', '0', 'selisih')['nominal_setor_aktual']);
        foreach (['9223372036854775808', '9007199254740992', '1e10', '-1', 9007199254740993] as $invalid) {
            try { Report::deposit($invalid, '9007199254740993', null); self::fail('Invalid deposit accepted'); }
            catch (DomainException $e) { self::assertNotSame('', $e->getMessage()); }
        }
    }

    public function testStatusMatrixAndLegacy(): void
    {
        foreach ([['serah'], ['terima', 'tahu', 'buka'], ['tahu', 'buka']] as $status => $allowed) {
            foreach (Report::PERMISSIONS as $action => $permission) {
                $row = ['shift' => 1, 'status' => $status, 'is_legacy' => 0, 'diketahui_at' => null];
                self::assertSame(in_array($action, $allowed, true), Report::eligible($row, $action));
                self::assertFalse(Report::eligible(['shift' => 0] + $row, $action));
                self::assertFalse(Report::eligible(['is_legacy' => 1] + $row, $action));
            }
        }
        self::assertFalse(Report::eligible(['shift' => 2, 'status' => 2, 'is_legacy' => 0, 'diketahui_at' => '2026-12-02 10:00:00'], 'tahu'));
    }
}