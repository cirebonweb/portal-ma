<?php
use App\Libraries\PrintingPaymentService;
use App\Libraries\PrintingReportService as Report;
use App\Controllers\Printing\Nota;

$value = static fn ($v) => esc($v === null || $v === '' ? '—' : (string) $v);
$legacy = $report['is_legacy'] || (int) $report['shift'] === 0;
$gross = array_column($gross, 'total', 'metode_bayar');
$labels = ['serah' => 'Serahkan', 'terima' => 'Terima dan kunci', 'tahu' => 'Catat Mengetahui', 'buka' => 'Buka kembali'];
?>
<?= $this->extend('layout/template') ?>
<?= $this->section('konten') ?>
<section class="content"><div class="container-fluid">
<p><a href="<?= site_url('printing/laporan') ?>">Laporan Harian</a> · <a href="<?= site_url('printing/log-laporan') ?>">Riwayat Laporan</a></p>
<div class="card"><div class="card-body">
<p><a class="btn btn-secondary" href="<?= site_url('printing/laporan/cetak/' . $report['id']) ?>">Pratinjau cetak laporan</a></p>
<h2><?= $value($report['tanggal']) ?> · <?= $value(Report::SHIFT[$report['shift']] ?? null) ?> · <?= $value(Report::STATUS[$report['status']] ?? null) ?></h2>
<?php if ($legacy): ?><p>Laporan legacy hanya-baca. Ringkasan neto mengikuti header historis; bruto per metode berasal dari rincian yang tersedia.</p>
<?php else: ?><p>Jadwal setoran: <?= (int) $report['shift'] === 1 ? 'sore hari pada tanggal laporan' : 'pagi hari tanggal ' . esc(date('Y-m-d', strtotime($report['tanggal'] . ' +1 day'))) ?>.</p><?php endif ?>
<table class="table"><thead><tr><th>Metode</th><th>Bruto dari rincian</th><th>Neto tersimpan</th></tr></thead><tbody>
<?php foreach (['tunai','transfer','qris'] as $index => $method): ?>
<tr><th><?= PrintingPaymentService::METHODS[$index] ?></th><td><?= $value($gross[$index] ?? ($legacy ? null : '0')) ?></td><td><?= $value($report[$method]) ?></td></tr>
<?php endforeach ?>
</tbody></table>
<dl>
<?php foreach (['pemasukan'=>'Pemasukan bruto','pengeluaran'=>'Pengeluaran historis','pendapatan'=>'Pendapatan neto','nominal_setor_otomatis'=>'Setoran otomatis','nominal_setor_aktual'=>'Setoran aktual','selisih_setor'=>'Selisih','alasan_selisih'=>'Alasan selisih','keterangan'=>'Keterangan'] as $key => $label): ?>
<dt><?= $label ?></dt><dd><?= $value($report[$key]) ?></dd>
<?php endforeach ?>
<?php foreach (['serah'=>['Menyerahkan','diserahkan_at'],'terima'=>['Menerima','diterima_at'],'tahu'=>['Mengetahui','diketahui_at'],'kunci'=>['Mengunci','terkunci_at']] as $key => [$label,$time]): ?>
<dt><?= $label ?></dt><dd><?= $value($report['petugas_' . $key]) ?> · <?= $value($report[$time]) ?></dd>
<?php endforeach ?>
</dl>
<?php $negative = str_starts_with((string) $report['nominal_setor_otomatis'], '-'); ?>
<?php if (!$legacy && $negative): ?><p class="alert alert-warning">Tunai neto negatif: lakukan rekonsiliasi kas sebelum setoran.</p><?php endif ?>
<p id="reportMessage" role="status" aria-live="polite"></p>
<?php foreach ($actions as $action): ?>
<?php if ($action === 'serah' && $negative) continue; ?>
<form class="report-action mb-3" method="post" action="<?= site_url('printing/laporan/' . $action . '/' . $report['id']) ?>">
<?= csrf_field() ?>
<input type="hidden" name="revision" value="<?= esc($revision, 'attr') ?>">
<?php if ($action === 'serah'): ?><label for="depositActual">Setoran aktual</label><input id="depositActual" class="form-control" name="nominal_setor_aktual" inputmode="numeric" pattern="[0-9]{1,19}" maxlength="19" value="<?= esc((string) $report['nominal_setor_otomatis'], 'attr') ?>" required><?php endif ?>
<?php if (in_array($action, ['serah','buka'], true)): ?><label for="alasan-<?= $action ?>"><?= $action === 'buka' ? 'Alasan buka kembali' : 'Alasan bila berbeda' ?></label><textarea id="alasan-<?= $action ?>" class="form-control" name="alasan" maxlength="255" <?= $action === 'buka' ? 'required' : '' ?>></textarea><?php endif ?>
<button type="submit" class="btn btn-primary mt-2"><?= $labels[$action] ?></button>
</form>
<?php endforeach ?>
</div></div>
<div class="card"><div class="card-body table-responsive"><h3>Rincian penerimaan dan pengeluaran</h3>
<form id="reportDetailFilter" method="get" action="<?= site_url('printing/laporan/detail/' . $report['id']) ?>" class="form-inline mb-3">
<?php foreach (['metode_bayar' => ['Metode', PrintingPaymentService::METHODS], 'status_bayar' => ['Status saat bayar', array_slice(Nota::STATUS_NOTA, 0, 3)]] as $field => [$label, $options]): ?>
<label class="mr-2" for="<?= $field ?>"><?= $label ?></label><select class="form-control mr-3" id="<?= $field ?>" name="<?= $field ?>"><option value="">Semua</option>
<?php foreach ($options as $code => $text): ?><option value="<?= $code ?>" <?= $filters[$field] === $code ? 'selected' : '' ?>><?= esc($text) ?></option><?php endforeach ?>
</select>
<?php endforeach ?>
<button type="submit" class="btn btn-secondary">Filter rincian</button>
</form>
<table class="table"><thead><tr><th>Referensi</th><th>Nama</th><th>Qty / satuan</th><th>Harga</th><th>Metode</th><th>Status saat bayar</th><th>Pemasukan</th><th>Pengeluaran</th><th>Keterangan</th></tr></thead><tbody>
<?php foreach ($details as $row): ?>
<?php $fallback = !$legacy && !$row['is_legacy'] && ($row['nama'] === null || $row['nama'] === '') && $row['nama_master'] !== null; ?>
<tr><td><?= $value($row['no_referensi_legacy'] ?? $row['no_nota']) ?></td><td><?= $value($fallback ? $row['nama_master'] : $row['nama']) ?><?= $fallback ? ' (nama master saat ini)' : '' ?></td>
<td><?= $value($row['qty']) ?> <?= $value($row['satuan']) ?></td><td><?= $value($row['harga']) ?></td><td><?= $value(PrintingPaymentService::METHODS[$row['metode_bayar']] ?? null) ?></td><td><?= $value(Nota::STATUS_NOTA[$row['status_bayar']] ?? null) ?></td><td><?= $value($row['pemasukan']) ?></td><td><?= $value($row['pengeluaran']) ?></td><td><?= $value($row['keterangan']) ?></td></tr>
<?php endforeach ?>
</tbody></table></div></div>
<div class="card"><div class="card-body table-responsive"><h3>Refund terkait</h3><p>Neto di atas sudah memperhitungkan refund terkait; rincian ini tidak dikurangkan lagi.</p>
<table class="table"><thead><tr><th>Nota</th><th>Tanggal</th><th>Metode</th><th>Nominal</th><th>Alasan</th></tr></thead><tbody>
<?php foreach ($refunds as $row): ?><tr><td><?= $value($row['no_nota']) ?></td><td><?= $value($row['tgl_refund']) ?></td><td><?= $value(PrintingPaymentService::METHODS[$row['metode_refund']] ?? null) ?></td><td><?= $value($row['nominal']) ?></td><td><?= $value($row['alasan']) ?></td></tr><?php endforeach ?>
</tbody></table></div></div>
<div class="card"><div class="card-body table-responsive"><h3>Jejak laporan</h3><?= view('printing/laporan/log', ['logs' => $logs]) ?></div></div>
</div></section>
<?= $this->endSection() ?>
<?= $this->section('js') ?><script src="<?= versi('js/printing/report.js') ?>" defer></script><?= $this->endSection() ?>