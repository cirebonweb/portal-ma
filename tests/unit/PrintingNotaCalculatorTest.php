<?php

namespace Tests\Unit;

use App\Libraries\PrintingNotaCalculator;
use CodeIgniter\Test\CIUnitTestCase;

final class PrintingNotaCalculatorTest extends CIUnitTestCase
{
    private function line(array $product = [], array $input = [], array $price = []): array
    {
        return ['product' => array_replace(['rumus' => '0', 'lebar' => '0.00', 'panjang' => '0.00', 'kategori' => 0, 'harga' => 28000, 'hpp' => 12000], $product),
            'input' => array_replace(['qty' => '1', 'lebar' => '1.01', 'panjang' => '1.01'], $input),
            'price' => array_replace(['harga' => 27000, 'sumber' => 'promo'], $price)];
    }

    public function testPhysicalPrecisionAndPromoContract(): void
    {
        $r = (new PrintingNotaCalculator())->calculate([$this->line()], 'persen', '0', '10');
        $this->assertSame(28000, $r['total']); // ceil(27000*1.0201/500)*500
        $this->assertSame(12242, $r['items'][0]['hpp_total']);
        $this->assertSame(1021, $r['items'][0]['promo_nominal']);
        $this->assertSame('1.02', $r['items'][0]['luas']);
        foreach (['default' => 28000, 'tipe' => 26000, 'khusus' => 25000] as $source => $price) {
            $r = (new PrintingNotaCalculator())->calculate([$this->line([], [], ['harga' => $price, 'sumber' => $source])], 'nominal', '0', '10');
            $this->assertSame(0, $r['items'][0]['promo_nominal']);
            $this->assertSame((int) ceil($price * 1.0201 / 500) * 500, $r['total']);
        }
    }

    public function testMinimumAndQty(): void
    {
        $calc = new PrintingNotaCalculator();
        $this->expectException(\DomainException::class);
        $calc->calculate([$this->line([], ['lebar' => '.5', 'panjang' => '1'])], 'persen', '0', '10');
    }

    public function testMinimumUsesPhysicalHpp(): void
    {
        $r = (new PrintingNotaCalculator())->calculate([$this->line([], ['lebar' => '0.50', 'panjang' => '0.50', 'harga_min' => 1])], 'persen', '0', '10');
        $this->assertSame(27000, $r['total']);
        $this->assertSame(3000, $r['items'][0]['hpp_total']);
        $this->assertSame(1000, $r['items'][0]['promo_nominal']);
        $line = $this->line(['rumus' => 1, 'lebar' => '0.60', 'panjang' => '1.60'], ['lebar' => '0.60', 'panjang' => '1.60', 'qty' => 3]);
        $r = (new PrintingNotaCalculator())->calculate([$line], 'nominal', 1234, 10);
        $this->assertSame(80000, $r['total']);
        $this->assertSame(1000, $r['diskon_efektif']);
        $this->assertSame(36000, $r['items'][0]['hpp_total']);
    }

    public function testAllocationResidueSmallItemsAndFree(): void
    {
        $lines = [];
        foreach ([501, 1001, 1501] as $price) $lines[] = $this->line(['hpp' => 0], ['lebar' => 1, 'panjang' => 1], ['harga' => $price, 'sumber' => 'default']);
        $calc = new PrintingNotaCalculator();
        foreach ([['persen', '17.25'], ['nominal', 1001], ['persen', 100]] as [$mode, $discount]) {
            $r = $calc->calculate($lines, $mode, $discount, 10);
            $this->assertSame($r['diskon_efektif'], array_sum(array_column($r['items'], 'alokasi_diskon')));
            $this->assertSame($r['total'], array_sum(array_column($r['items'], 'jumlah_bersih')));
            $this->assertTrue($r['needs_approval']);
            foreach ($r['items'] as $item) $this->assertLessThanOrEqual($item['jumlah'], $item['alokasi_diskon']);
        }
        $this->assertTrue($r['gratis']);
        $this->assertSame(0, $r['total']);
    }

    public function testLargeAllocationDoesNotOverflow(): void
    {
        $lines = [$this->line(['hpp' => 0], ['lebar' => 1, 'panjang' => 1], ['harga' => 2000000000, 'sumber' => 'default']), $this->line(['hpp' => 0], ['lebar' => 1, 'panjang' => 1], ['harga' => 2000000000, 'sumber' => 'default'])];
        $r = (new PrintingNotaCalculator())->calculate($lines, 'nominal', 3999999999, 10);
        $this->assertSame(500, $r['total']);
        $this->assertSame([250, 250], array_column($r['items'], 'jumlah_bersih'));
    }

    public function testInvalidInputsAndHppBoundary(): void
    {
        $calc = new PrintingNotaCalculator();
        $invalid = [
            $this->line([], ['qty' => '1.5']), $this->line([], ['qty' => '0']),
            $this->line([], ['lebar' => '1.001']), $this->line([], ['lebar' => '0']),
            $this->line([], ['harga_min' => 1]),
            $this->line(['rumus' => 1], ['harga_min' => 1]),
            $this->line(['lebar' => '1.00'], ['lebar' => '2']),
            $this->line(['hpp' => 28000], ['lebar' => 1, 'panjang' => 1], ['harga' => 28000, 'sumber' => 'default']),
            $this->line(['hpp' => 29000], ['lebar' => 1, 'panjang' => 1]),
            $this->line([], ['qty' => '9999999', 'lebar' => '999.99', 'panjang' => '999.99']),
        ];
        foreach ($invalid as $line) {
            try { $calc->calculate([$line], 'persen', 0, 10); $this->fail('Invalid line accepted'); }
            catch (\DomainException $e) { $this->assertNotEmpty($e->getMessage()); }
        }
        foreach ([['persen', 101], ['nominal', 99999999], ['invalid', 0]] as [$mode, $discount]) {
            try { $calc->calculate([$this->line()], $mode, $discount, 10); $this->fail('Invalid discount accepted'); }
            catch (\DomainException $e) { $this->assertNotEmpty($e->getMessage()); }
        }
        $this->assertFalse($calc->calculate([$this->line()], 'persen', 10, 10)['needs_approval']);
        $this->expectException(\DomainException::class);
        $calc->calculate([], 'persen', 0, 10);
    }

    public function testDeterministicAllocationPropertyCases(): void
    {
        $calc = new PrintingNotaCalculator();
        mt_srand(9);
        for ($sample = 0; $sample < 200; ++$sample) {
            $lines = [];
            for ($i = 0, $count = mt_rand(1, 20); $i < $count; ++$i) {
                $lines[] = $this->line(['hpp' => 0], ['lebar' => 1, 'panjang' => 1], ['harga' => mt_rand(1, 1000000), 'sumber' => 'default']);
            }
            $r = $calc->calculate($lines, 'persen', (string) mt_rand(0, 99), '10');
            $this->assertSame($r['diskon_efektif'], array_sum(array_column($r['items'], 'alokasi_diskon')));
            $this->assertSame($r['total'], array_sum(array_column($r['items'], 'jumlah_bersih')));
            $this->assertSame(0, $r['total'] % 500);
            $this->assertSame($r, $calc->calculate($lines, 'persen', $r['diskon_persen'], '10'));
        }
    }

    public function testDiscountedHppStrictBoundaryAndItemSmallResidue(): void
    {
        $calc = new PrintingNotaCalculator();
        foreach ([999, 1000, 1001] as $hpp) {
            $line = $this->line(['hpp' => $hpp], ['lebar' => 1, 'panjang' => 1], ['harga' => 2000, 'sumber' => 'default']);
            try {
                $r = $calc->calculate([$line], 'persen', 50, 10);
                $this->assertSame(999, $hpp);
                $this->assertSame(1000, $r['items'][0]['jumlah_bersih']);
            } catch (\DomainException $e) { $this->assertGreaterThanOrEqual(1000, $hpp); }
        }
        $small = $this->line(['hpp' => 0], ['lebar' => 1, 'panjang' => 1], ['harga' => 1, 'sumber' => 'default']);
        $large = $this->line(['hpp' => 0], ['lebar' => 1, 'panjang' => 1], ['harga' => 1000000, 'sumber' => 'default']);
        $this->expectException(\DomainException::class); // Item kecil menjadi nol; tidak boleh meloloskan HPP 0.
        $calc->calculate([$small, $large], 'nominal', 1000000, 10);
    }
}