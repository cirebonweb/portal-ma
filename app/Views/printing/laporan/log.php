<table class="table"><thead><tr><th>Laporan</th><th>Waktu</th><th>Petugas</th><th>Aksi</th><th>Status sebelum → sesudah</th><th>Catatan</th></tr></thead><tbody>
<?php foreach ($logs as $row): ?>
<tr><td><a href="<?= site_url('printing/laporan/detail/' . $row['laporan_id']) ?>"><?= esc($row['tanggal']) ?> · <?= esc(\App\Libraries\PrintingReportService::SHIFT[$row['shift']] ?? '—') ?></a></td>
<td><?= esc($row['created_at'] ?? '—') ?></td><td><?= esc($row['username'] ?? '—') ?></td><td><?= esc($row['aksi']) ?></td>
<td><?= esc(\App\Libraries\PrintingReportService::STATUS[$row['status_sebelum']] ?? '—') ?> → <?= esc(\App\Libraries\PrintingReportService::STATUS[$row['status_sesudah']] ?? '—') ?></td>
<td><?php if (preg_match('/\Abayar_(?:metode|hapus):[0-9]+\z/', $row['aksi'])): ?>
<?php $payment = json_decode($row['catatan'], true); if (is_array($payment)): ?>
Pembayaran #<?= esc($payment['id']) ?>, urutan <?= esc($payment['urutan']) ?>, Rp<?= esc($payment['bayar']) ?>,
<?= esc(\App\Libraries\PrintingPaymentService::METHODS[$payment['metode']] ?? '—') ?>
<?php if ($payment['baru'] !== null): ?> → <?= esc(\App\Libraries\PrintingPaymentService::METHODS[$payment['baru']] ?? '—') ?><?php endif ?>.
<?php if ($payment['bukti'] !== null && aksesModul('printing.pembayaran') && (new \App\Libraries\PrintingAccess())->allows('printing.h09', auth()->user())): ?>
<a href="<?= site_url('printing/pembayaran/bukti-arsip/' . $row['id']) ?>">Bukti sebelumnya</a><?php endif ?>
<?php endif ?>
<?php else: ?><?= esc($row['catatan'] ?? '—') ?><?php endif ?></td></tr>
<?php endforeach ?>
</tbody></table>