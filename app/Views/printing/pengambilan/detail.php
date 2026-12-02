<?php
use App\Libraries\PrintingPickupService as Pickup;

$active = (int) $header['status_nota'] !== 3 && !$legacyUncertain;
$statuses = ['Draft produksi', 'Antrian', 'Pending', 'Proses', 'Selesai', 'Batal'];
$target = 'printing/pengambilan/nota/' . $header['id'];
$ready = $active && $canPickup ? array_filter($items, static fn ($i) => Pickup::remaining($i) > 0) : [];
?>
<?= $this->extend('layout/template') ?>
<?= $this->section('konten') ?>
<section class="content"><div class="container-fluid card"><div class="card-body">
<?php if ($message = session()->getFlashdata('pickupError')): ?><p class="alert alert-danger"><?= esc($message) ?></p><?php endif ?>
<?php if ($message = session()->getFlashdata('pickupSuccess')): ?><p class="alert alert-success"><?= esc($message) ?></p><?php endif ?>
<?php if ($legacyUncertain): ?><p class="alert alert-warning">Status pengambilan legacy belum dapat direkonsiliasi.</p><?php endif ?>
<h2 class="h5">Barang dan status produksi</h2>
<table class="table"><thead><tr><th>Item</th><th>Qty</th><th>Sudah diambil</th><th>Produksi</th></tr></thead><tbody>
<?php foreach ($items as $item): ?>
<tr><td><?= esc($item['kode'] . ' — ' . $item['tema']) ?></td><td><?= esc($item['qty']) ?></td><td><?= esc($item['qty_diambil']) ?></td><td>
<?= esc($statuses[$item['status_cetak']] ?? 'Legacy') ?>
<?php if ($active && $canProduce): foreach (Pickup::next($item) as $next): ?>
<form method="post" action="<?= site_url($target . '/produksi/' . $item['id']) ?>" class="d-inline"><?= csrf_field() ?><button class="btn btn-sm btn-outline-primary" name="status" value="<?= $next ?>">Tandai <?= esc($statuses[$next]) ?></button></form>
<?php endforeach; endif ?>
</td></tr>
<?php endforeach ?>
</tbody></table>
<?php if ($ready): ?>
<form method="post" action="<?= site_url($target) ?>" class="border rounded p-3 mb-3">
<?= csrf_field() ?><input type="hidden" name="revision" value="<?= esc($revision) ?>">
<h2 class="h5">Catat pengambilan manual atau SPB</h2>
<label for="pickup-mode">Mode</label><select class="form-control" id="pickup-mode" name="mode"><option value="manual">Manual tanpa SPB</option><option value="spb">Terbitkan nomor SPB</option></select>
<div class="form-group"><label for="pickup-name">Nama pengambil</label><input id="pickup-name" class="form-control" name="nama_pengambil" required maxlength="100"></div>
<div class="form-group"><label for="pickup-date">Tanggal pengambilan</label><input id="pickup-date" class="form-control" name="tgl_pengambilan" type="date" required></div>
<?php foreach ($ready as $item): $remaining = Pickup::formatQty(Pickup::remaining($item)); ?>
<div class="form-group"><label for="qty-<?= $item['id'] ?>"><?= esc($item['kode'] . ' — ' . $item['tema'] . ' (tersisa ' . $remaining . ')') ?></label><input id="qty-<?= $item['id'] ?>" class="form-control" name="qty[<?= $item['id'] ?>]" type="number" min="0" max="<?= esc($remaining) ?>" step="<?= $header['is_legacy'] ? '0.01' : '1' ?>"></div>
<?php endforeach ?>
<button class="btn btn-primary">Simpan qty pilihan</button> <button class="btn btn-outline-primary" name="semua" value="1">Ambil semua barang tersisa yang siap</button>
</form>
<?php endif ?>
<h2 class="h5">Riwayat pengambilan</h2>
<table class="table"><thead><tr><th>Transaksi</th><th>Tanggal</th><th>Pengambil</th><th>Petugas</th><th>Item</th><th>Qty</th></tr></thead><tbody>
<?php foreach ($history as $row): ?><tr><td><?= esc($row['no_spb'] ?? ('Manual #' . $row['id'])) ?><?= $row['batal_at'] ? ' (Batal)' : '' ?></td><td><?= esc($row['tgl_pengambilan']) ?></td><td><?= esc($row['nama_pengambil']) ?></td><td><?= esc($row['username']) ?></td><td><?= esc($row['kode']) ?></td><td><?= esc($row['qty']) ?></td></tr><?php endforeach ?>
<?php if (!$history): ?><tr><td colspan="6">Belum ada catatan pengambilan.</td></tr><?php endif ?>
</tbody></table>
<?php if ($active && $canCorrect): ?>
<?php $groups = []; foreach ($history as $row) if (!$row['batal_at']) $groups[$row['id']][] = $row; ?>
<?php foreach ($groups as $pickupId => $rows): $pickup = $rows[0]; $qty = array_column($rows, 'qty', 'nota_isi_id'); ?>
<details class="mb-3"><summary>Koreksi <?= esc($pickup['no_spb'] ?? ('Manual #' . $pickupId)) ?></summary>
<form method="post" action="<?= site_url($target . '/koreksi/' . $pickupId) ?>" class="border rounded p-3">
<?= csrf_field() ?><input type="hidden" name="revision" value="<?= esc($revision) ?>">
<label>Nama pengambil <input class="form-control" name="nama_pengambil" required maxlength="100" value="<?= esc($pickup['nama_pengambil']) ?>"></label>
<label>Tanggal <input class="form-control" name="tgl_pengambilan" type="date" required value="<?= esc($pickup['tgl_pengambilan']) ?>"></label>
<?php foreach ($items as $item): if ((int) $item['kategori_snapshot'] !== 0 || ((int) $item['status_cetak'] !== 4 && !isset($qty[$item['id']]))) continue; ?>
<label><?= esc($item['kode']) ?> <input class="form-control" name="qty[<?= $item['id'] ?>]" type="number" min="0" step="<?= $header['is_legacy'] ? '0.01' : '1' ?>" value="<?= esc($qty[$item['id']] ?? '') ?>"></label>
<?php endforeach ?>
<label>Alasan <input class="form-control" name="alasan" required maxlength="255"></label>
<button class="btn btn-primary" name="aksi" value="koreksi">Simpan koreksi</button>
<button class="btn btn-outline-danger" name="aksi" value="batal">Batalkan pencatatan (barang tidak pernah diambil)</button>
</form></details>
<?php endforeach; endif ?>
</div></div></section>
<?= $this->endSection() ?>