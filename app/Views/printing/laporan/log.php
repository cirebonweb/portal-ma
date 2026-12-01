<table class="table"><thead><tr><th>Laporan</th><th>Waktu</th><th>Petugas</th><th>Aksi</th><th>Status sebelum → sesudah</th><th>Catatan</th></tr></thead><tbody>
<?php foreach ($logs as $row): ?>
<tr><td><a href="<?= site_url('printing/laporan/detail/' . $row['laporan_id']) ?>"><?= esc($row['tanggal']) ?> · <?= esc(\App\Libraries\PrintingReportService::SHIFT[$row['shift']] ?? '—') ?></a></td>
<td><?= esc($row['created_at'] ?? '—') ?></td><td><?= esc($row['username'] ?? '—') ?></td><td><?= esc($row['aksi']) ?></td>
<td><?= esc(\App\Libraries\PrintingReportService::STATUS[$row['status_sebelum']] ?? '—') ?> → <?= esc(\App\Libraries\PrintingReportService::STATUS[$row['status_sesudah']] ?? '—') ?></td>
<td><?= esc($row['catatan'] ?? '—') ?></td></tr>
<?php endforeach ?>
</tbody></table>