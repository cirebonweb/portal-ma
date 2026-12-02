<?php
use App\Controllers\Printing\Nota;
use App\Libraries\PrintingPaymentService as Payment;

$money = static fn ($n) => preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', (string) $n);
?>
<?= $this->extend('printing/cetak-layout') ?>
<?= $this->section('opsi') ?>
<?php if ($canPrintPayments || $canPrintPickup): ?>
<form method="get" action="<?= esc(site_url('printing/nota/cetak/' . $header['id']), 'attr') ?>">
<?php if ($canPrintPayments): ?><label><input type="checkbox" name="pembayaran" value="1" <?= $payments !== null ? 'checked' : '' ?>> Pembayaran</label><?php endif ?>
<?php if ($canPrintPickup): ?><label><input type="checkbox" name="pengambilan" value="1" <?= $pickups !== null ? 'checked' : '' ?>> Pengambilan Barang</label><?php endif ?>
<button>Terapkan</button></form>
<?php endif ?>
<?= $this->endSection() ?>
<?= $this->section('identitas') ?>
<p><?= esc($header['tgl_nota']) ?> · <?= esc($header['konsumen'] ?? '—') ?></p>
<?php if (!empty($header['whatsapp'])): ?><p>WhatsApp: <?= esc($header['whatsapp']) ?></p><?php endif ?>
<?php if ((int) $header['status_nota'] === 3): ?><p class="cancelled">BATAL</p><?php else: ?><p><?= esc(Nota::STATUS_NOTA[$header['status_nota']] ?? '—') ?></p><?php endif ?>
<?= $this->endSection() ?>
<?= $this->section('dokumen') ?>
<table id="printNotaItems"><thead><tr><th>No.</th><th>Produk / tema</th><th>Ukuran</th><th>Qty</th><th>Finishing</th><th>Harga (Rp)</th><th>Promo (Rp)</th><th>Jumlah (Rp)</th></tr></thead><tbody>
<?php foreach ($items as $item): ?>
<tr><td><?= esc($item['urutan_item']) ?></td><td><?= esc($item['produk'] ?? '—') ?><br><?= esc($item['tema']) ?></td><td><?= (float) $item['lebar'] > 0 && (float) $item['panjang'] > 0 ? esc($item['lebar'] . ' × ' . $item['panjang']) : '—' ?></td><td><?= esc($item['qty']) ?></td><td><?= esc($item['finishing_custom'] ?? $item['finishing'] ?? '—') ?></td>
<?php foreach (['harga','promo_nominal','jumlah'] as $field): ?><td class="amount"><?= esc($money($item[$field])) ?></td><?php endforeach ?></tr>
<?php endforeach ?>
<?php if (!$items): ?><tr><td colspan="8">Tidak ada rincian aktif.</td></tr><?php endif ?>
</tbody></table>
<div class="columns"><div><h2>Catatan / ketentuan</h2><p class="lines"><?= esc(config('Printing')->ketentuanNota) ?></p></div><div class="sign"><h2>Hormat Kami</h2></div>
<div class="amounts"><dl><?php foreach (['subtotal'=>'Subtotal','diskon_efektif'=>'Diskon','total'=>'Total','bayar'=>'Bayar bersih','sisa'=>'Sisa','kelebihan_bayar'=>'Kelebihan bayar'] as $field => $label): ?><dt><?= $label ?></dt><dd>Rp<?= esc($money($header[$field])) ?></dd><?php endforeach ?></dl></div></div>
<?php if ($payments !== null): ?>
<h2>Pembayaran</h2><table id="printNotaPayments"><thead><tr><th>Urutan</th><th>Tanggal</th><th>Metode</th><th>Nominal (Rp)</th></tr></thead><tbody>
<?php foreach ($payments as $row): ?><tr><td><?= esc($row['urutan']) ?><?= $row['is_legacy'] ? ' (historis)' : '' ?></td><td><?= esc($row['tgl_bayar']) ?></td><td><?= esc(Payment::METHODS[$row['metode_bayar']] ?? '—') ?></td><td class="amount"><?= esc($money($row['uang_bayar'])) ?></td></tr><?php endforeach ?>
<?php if (!$payments): ?><tr><td colspan="4">Tidak ada rincian pembayaran.</td></tr><?php endif ?></tbody></table>
<?php if ($refunds): ?><h2>Refund (sudah tercermin pada bayar bersih)</h2><table><thead><tr><th>Tanggal</th><th>Metode</th><th>Nominal (Rp)</th></tr></thead><tbody>
<?php foreach ($refunds as $row): ?><tr><td><?= esc($row['tgl_refund']) ?></td><td><?= esc(Payment::METHODS[$row['metode_refund']] ?? '—') ?></td><td class="amount"><?= esc($money($row['nominal'])) ?></td></tr><?php endforeach ?></tbody></table><?php endif ?>
<?php endif ?>
<?php if ($pickups !== null): ?><h2>Pengambilan Barang</h2><table id="printNotaPickup"><thead><tr><th>Tanggal</th><th>Item</th><th>Qty</th><th>Pengambil</th><th>SPB</th></tr></thead><tbody>
<?php foreach ($pickups as $row): ?><tr><?php foreach (['tgl_pengambilan','kode','qty','nama_pengambil','no_spb'] as $field): ?><td><?= esc($row[$field] ?? '—') ?></td><?php endforeach ?></tr><?php endforeach ?>
<?php if (!$pickups): ?><tr><td colspan="5">Tidak ada pengambilan aktif.</td></tr><?php endif ?></tbody></table><?php endif ?>
<?= $this->endSection() ?>