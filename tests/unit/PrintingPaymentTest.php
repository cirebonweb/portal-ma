<?php

use App\Libraries\PrintingPaymentService;
use PHPUnit\Framework\TestCase;

final class PrintingPaymentTest extends TestCase
{
    public function testAmounts(): void
    {
        self::assertSame(['uang_terima'=>250, 'uang_kembali'=>50, 'uang_bayar'=>200, 'selisih_transfer_di_luar'=>false], PrintingPaymentService::amount(0, 250, 200));
        self::assertSame(['uang_terima'=>200, 'uang_kembali'=>0, 'uang_bayar'=>200, 'selisih_transfer_di_luar'=>true], PrintingPaymentService::amount(1, 250, 200));
        self::assertSame(150, PrintingPaymentService::amount(2, 150, 200)['uang_bayar']);
        self::assertSame(4294967295, PrintingPaymentService::amount(0, 4294967295, 4294967295)['uang_bayar']);
    }

    public function testQrisOverpaymentRejected(): void
    {
        $this->expectException(DomainException::class);
        PrintingPaymentService::amount(2, 201, 200);
    }

    public function testCapacityRejected(): void
    {
        $this->expectException(DomainException::class);
        PrintingPaymentService::amount(0, 4294967296, 4294967295);
    }
}