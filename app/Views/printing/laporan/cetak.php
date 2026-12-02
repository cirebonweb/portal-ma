<?php
use App\Controllers\Printing\Nota;
use App\Libraries\PrintingPaymentService as Payment;
use App\Libraries\PrintingReportService as Report;

$value = static fn ($v) => esc($v === null || $v === '' ? '—' : (string) $v);
$legacy = $report['is_legacy'] || (int) $report['shift'] === 0;
$gross = array_column($gross, 'total', 'metode_bayar');
?>
<?= $this->extend('printing/cetak-layout') ?>
<?= $this->section('identitas') ?>
<p><?= $value(Report::SHIFT[$report['shift']] ?? null) ?> · <?= $value(Report::STATUS[$report['status']] ?? null) ?></p>
<?php if ($legacy): ?><p>Laporan historis. Neto mengikuti header tersimpan.</p><?php endif ?>
<?= $this->endSection() ?>
<?= $this->section('dokumen') ?>
<h2>Rincian penerimaan dan pengeluaran</h2>
<table id="printReportRows"><thead><tr><th>Referensi</th><th>Nama</th><th>Qty / satuan</th><th>Harga</th><th>Metode</th><th>Status saat bayar</th><th>Pemasukan</th><th>Pengeluaran</th><th>Keterangan</th></tr></thead><tbody>
<?php foreach ($details as $row): ?>
<?php $fallback = !$legacy && !$row['is_legacy'] && ($row['nama'] === null || $row['nama'] === '') && $row['nama_master'] !== null; ?>
<tr><td><?= $value($row['no_referensi_legacy'] ?? $row['no_nota']) ?></td><td><?= $value($fallback ? $row['nama_master'] : $row['nama']) ?><?= $fallback ? ' (nama master saat ini)' : '' ?></td><td><?= $value($row['qty']) ?> <?= $value($row['satuan']) ?></td><td><?= $value($row['harga']) ?></td><td><?= $value(Payment::METHODS[$row['metode_bayar']] ?? null) ?></td><td><?= $value(Nota::STATUS_NOTA[$row['status_bayar']] ?? null) ?></td><td><?= $value($row['pemasukan']) ?></td><td><?= $value($row['pengeluaran']) ?></td><td><?= $value($row['keterangan']) ?></td></tr>
<?php endforeach ?></tbody></table>
<?php if ($refunds): ?><h2>Refund terkait</h2><p>Sudah diperhitungkan dalam pendapatan neto.</p>
<table id="printReportRefunds"><thead><tr><th>Nota</th><th>Tanggal</th><th>Metode</th><th>Nominal</th><th>Alasan</th></tr></thead><tbody>
<?php foreach ($refunds as $row): ?><tr><td><?= $value($row['no_nota']) ?></td><td><?= $value($row['tgl_refund']) ?></td><td><?= $value(Payment::METHODS[$row['metode_refund']] ?? null) ?></td><td><?= $value($row['nominal']) ?></td><td><?= $value($row['alasan']) ?></td></tr><?php endforeach ?></tbody></table><?php endif ?>
<div class="columns"><div><h2>Metode pembayaran</h2><table><thead><tr><th>Metode</th><th>Bruto</th><th>Neto</th></tr></thead><tbody>
<?php foreach (['tunai','transfer','qris'] as $i => $key): ?><tr><td><?= Payment::METHODS[$i] ?></td><td><?= $value($gross[$i] ?? ($legacy ? null : 0)) ?></td><td><?= $value($report[$key]) ?></td></tr><?php endforeach ?></tbody></table></div>
<div><h2>Ringkasan</h2><dl><?php foreach (['pemasukan'=>'Pemasukan bruto','pengeluaran'=>'Pengeluaran historis','pendapatan'=>'Pendapatan neto','nominal_setor_otomatis'=>'Setoran otomatis','nominal_setor_aktual'=>'Setoran aktual','selisih_setor'=>'Selisih','alasan_selisih'=>'Alasan selisih','keterangan'=>'Keterangan'] as $key => $label): ?><dt><?= $label ?></dt><dd><?= $value($report[$key]) ?></dd><?php endforeach ?></dl></div>
<div><h2>Pengesahan</h2><?php foreach (['serah'=>['Menyerahkan','diserahkan_at'],'terima'=>['Menerima','diterima_at'],'tahu'=>['Mengetahui','diketahui_at'],'kunci'=>['Mengunci','terkunci_at']] as $key => [$label,$time]): ?><p><?= $label ?>: <?= $value($report['petugas_' . $key]) ?> · <?= $value($report[$time]) ?></p><?php endforeach ?></div></div>
<?= $this->endSection() ?>