<?php

namespace App\Libraries;

/** Kalkulasi murni: uang integer, dimensi per 1/100, basis fisik per 1/10000. */
final class PrintingNotaCalculator
{
    public const MONEY_MAX = 4294967295;

    public static function decimal(mixed $value, int $max, string $label): int
    {
        if ((!is_string($value) && !is_int($value)) || !preg_match('/\A[0-9]{1,10}(?:\.[0-9]{1,2})?\z/', (string) $value)) throw new \DomainException($label . ' harus desimal maksimal dua angka.');
        $parts = explode('.', (string) $value);
        $scaled = (int) $parts[0] * 100 + (int) str_pad($parts[1] ?? '', 2, '0');
        if ($scaled > $max) throw new \DomainException($label . ' melampaui kapasitas kolom.');
        return $scaled;
    }

    public static function integer(mixed $value, int $max, string $label, int $min = 0): int
    {
        if ((!is_int($value) && !is_string($value)) || !preg_match('/\A[0-9]{1,10}\z/', (string) $value) || (int) $value < $min || (int) $value > $max) throw new \DomainException($label . ' tidak valid.');
        return (int) $value;
    }

    public static function format(int $hundredths): string
    {
        return intdiv($hundredths, 100) . '.' . str_pad((string) ($hundredths % 100), 2, '0', STR_PAD_LEFT);
    }

    private static function ceilDiv(int $a, int $b): int { return intdiv($a, $b) + ($a % $b ? 1 : 0); }
    private static function money(int $value): int
    {
        if ($value < 0 || $value > self::MONEY_MAX) throw new \DomainException('Nominal melampaui kapasitas unsigned INT.');
        return $value;
    }

    private static function physicalMoney(int $unit, int $basis, int $divisor): int
    {
        // Batasi sebelum perkalian agar overflow tidak berubah menjadi float PHP.
        if ($unit > 0 && $basis > intdiv(self::MONEY_MAX * $divisor, $unit)) throw new \DomainException('Nominal fisik melampaui kapasitas kolom.');
        return self::money(self::ceilDiv($unit * $basis, $divisor));
    }

    public static function offerHpp(array $item, mixed $unit): array
    {
        $rumus = self::integer($item['rumus_snapshot'], 1, 'Rumus');
        $qty = self::integer($item['qty'], 9999999, 'Qty', 1);
        $width = self::decimal($item['lebar'], 99999, 'Lebar');
        $length = self::decimal($item['panjang'], 99999, 'Panjang');
        if ($rumus === 0 && (!$width || !$length)) throw new \DomainException('Dimensi luas harus positif.');
        $hpp = self::integer($unit, self::MONEY_MAX, 'HPP');
        return ['hpp_satuan' => $hpp, 'hpp_total' => self::physicalMoney($hpp, $rumus === 0 ? $width * $length * $qty : $qty, $rumus === 0 ? 10000 : 1)];
    }

    /** $lines berasal dari master/resolver sah, bukan nominal kiriman browser. */
    public function calculate(array $lines, string $discountMode, mixed $discount, mixed $normalLimit): array
    {
        if (!$lines || count($lines) > 65535) throw new \DomainException('Nota wajib memiliki item, maksimal 65535.');
        $items = [];
        $subtotal = 0;
        foreach ($lines as $line) {
            if (isset($line['historical'])) {
                $item = $line['historical'];
                $subtotal = self::money($subtotal + (int) $item['jumlah']);
                $items[] = $item;
                continue;
            }
            $p = $line['product']; $input = $line['input']; $price = $line['price'];
            $qty = self::integer($input['qty'] ?? null, 9999999, 'Qty', 1);
            $rumus = self::integer($p['rumus'], 1, 'Rumus');
            $width = self::decimal($p['lebar'], 99999, 'Lebar master');
            $length = self::decimal($p['panjang'], 99999, 'Panjang master');
            foreach (['lebar' => &$width, 'panjang' => &$length] as $field => &$dimension) {
                if ($dimension === 0 && $rumus === 0) $dimension = self::decimal($input[$field] ?? null, 99999, $field);
                elseif (isset($input[$field]) && self::decimal($input[$field], 99999, $field) !== $dimension) throw new \DomainException('Ukuran tetap tidak boleh diubah.');
                if ($rumus === 0 && $dimension === 0) throw new \DomainException('Dimensi luas harus positif.');
            }
            unset($dimension);
            $area = $width * $length; // 4 angka desimal tetap utuh selama hitung uang/HPP.
            if ($area > 99999999900) throw new \DomainException('Luas melebihi kapasitas kolom.');
            $basis = $rumus === 0 ? $area * $qty : $qty;
            $divisor = $rumus === 0 ? 10000 : 1;
            $unit = self::integer($price['harga'], self::MONEY_MAX, 'Harga', 1);
            $hpp = self::integer($p['hpp'], self::MONEY_MAX, 'HPP');
            $minimum = self::integer($input['harga_min'] ?? 0, 1, 'Harga minimum');
            if ($minimum && ($rumus !== 0 || $basis > 10000)) throw new \DomainException('Harga minimum hanya luas fisik maksimal satu satuan.');
            $raw = $minimum ? $unit : self::physicalMoney($unit, $basis, $divisor);
            $amount = self::money(self::ceilDiv($raw, 500) * 500);
            $hppTotal = self::physicalMoney($hpp, $basis, $divisor);
            $promo = 0;
            if ($price['sumber'] === 'promo') {
                $promoUnit = self::integer($p['harga'], self::MONEY_MAX, 'Harga master', 1) - $unit;
                if ($promoUnit < 0) throw new \DomainException('Kontrak promo tidak konsisten.');
                $promo = $minimum ? $promoUnit : self::physicalMoney($promoUnit, $basis, $divisor);
            }
            $subtotal = self::money($subtotal + $amount);
            $items[] = ['lebar' => self::format($width), 'panjang' => self::format($length), 'luas' => self::format(intdiv($area + 50, 100)),
                'qty' => $qty, 'kategori_snapshot' => (int) $p['kategori'], 'rumus_snapshot' => $rumus,
                'hpp_satuan' => $hpp, 'hpp_total' => $hppTotal, 'harga' => $unit, 'harga_min' => $minimum,
                'promo_nominal' => $promo, 'jumlah' => $amount, 'sumber_harga' => $price['sumber']];
        }
        if ($subtotal === 0) throw new \DomainException('Subtotal harus positif.');
        $limit = self::decimal($normalLimit, 10000, 'Batas diskon setting');
        if ($discountMode === 'persen') {
            $percent = self::decimal($discount, 10000, 'Diskon persen');
            // Snapshot nominal rupiah terdekat; total dihitung langsung dari rasio persen tepat.
            $nominal = intdiv($subtotal * $percent + 5000, 10000);
            $total = self::ceilDiv($subtotal * (10000 - $percent), 5000000) * 500;
            $special = $percent > $limit;
        } elseif ($discountMode === 'nominal') {
            $nominal = self::integer($discount, $subtotal, 'Diskon nominal');
            $percent = intdiv($nominal * 10000 + intdiv($subtotal, 2), $subtotal);
            $total = self::ceilDiv($subtotal - $nominal, 500) * 500;
            $special = $nominal * 10000 > $subtotal * $limit;
        } else throw new \DomainException('Pilih diskon persen atau nominal.');
        $effective = $subtotal - $total;
        $free = $nominal === $subtotal && $total === 0;
        $special = $special || $free;
        $allocated = 0; $remainders = [];
        foreach ($items as $key => &$item) {
            // Pecah rasio dengan basis 65536 agar operasi terbesar tetap < 2^63.
            $q = intdiv($effective, 65536); $r = $effective % 65536;
            $high = $q * $item['jumlah'];
            $base = intdiv($high, $subtotal) * 65536;
            $tail = ($high % $subtotal) * 65536 + $r * $item['jumlah'];
            $item['alokasi_diskon'] = $base + intdiv($tail, $subtotal);
            $remainders[$key] = $tail % $subtotal;
            $allocated += $item['alokasi_diskon'];
        }
        unset($item);
        arsort($remainders, SORT_NUMERIC); // Seri mempertahankan urutan item.
        $residue = $effective - $allocated;
        foreach (array_keys($remainders) as $key) {
            if ($residue === 0) break;
            if ($items[$key]['alokasi_diskon'] < $items[$key]['jumlah']) { ++$items[$key]['alokasi_diskon']; --$residue; }
        }
        if ($residue !== 0) throw new \LogicException('Residu alokasi tidak habis.');
        foreach ($items as &$item) {
            $item['jumlah_bersih'] = $item['jumlah'] - $item['alokasi_diskon'];
            if ($item['hpp_total'] === null && $item['jumlah_bersih'] !== (int) ($item['historical_net'] ?? -1)) throw new \DomainException('HPP historis tidak diketahui; perubahan margin item ditahan.');
            if (!$free && $item['hpp_total'] !== null && $item['jumlah_bersih'] <= $item['hpp_total']) throw new \DomainException('Jumlah bersih setiap item wajib lebih besar dari HPP.');
            unset($item['historical_net']);
        }
        unset($item);
        return ['subtotal' => $subtotal, 'diskon_persen' => self::format($percent), 'diskon_nominal' => $nominal, 'diskon_efektif' => $effective,
            'total' => $total, 'needs_approval' => $special, 'gratis' => $free, 'items' => $items];
    }
}