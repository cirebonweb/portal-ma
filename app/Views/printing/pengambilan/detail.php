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
<h2 class="h5">Catat pengambilan manual</h2>
<div class="form-group"><label for="pickup-name">Nama pengambil</label><input id="pickup-name" class="form-control" name="nama_pengambil" required maxlength="100"></div>
<div class="form-group"><label for="pickup-date">Tanggal pengambilan</label><input id="pickup-date" class="form-control" name="tgl_pengambilan" type="date" required></div>
<?php foreach ($ready as $item): $remaining = Pickup::formatQty(Pickup::remaining($item)); ?>
<div class="form-group"><label for="qty-<?= $item['id'] ?>"><?= esc($item['kode'] . ' — ' . $item['tema'] . ' (tersisa ' . $remaining . ')') ?></label><input id="qty-<?= $item['id'] ?>" class="form-control" name="qty[<?= $item['id'] ?>]" type="number" min="0" max="<?= esc($remaining) ?>" step="0.01"></div>
<?php endforeach ?>
<button class="btn btn-primary">Simpan qty pilihan</button> <button class="btn btn-outline-primary" name="semua" value="1">Ambil semua barang tersisa yang siap</button>
</form>
<?php endif ?>
<h2 class="h5">Riwayat pengambilan</h2>
<table class="table"><thead><tr><th>Transaksi</th><th>Tanggal</th><th>Pengambil</th><th>Petugas</th><th>Item</th><th>Qty</th></tr></thead><tbody>
<?php foreach ($history as $row): ?><tr><td><?= esc($row['no_spb'] ?? ('Manual #' . $row['id'])) ?></td><td><?= esc($row['tgl_pengambilan']) ?></td><td><?= esc($row['nama_pengambil']) ?></td><td><?= esc($row['username']) ?></td><td><?= esc($row['kode']) ?></td><td><?= esc($row['qty']) ?></td></tr><?php endforeach ?>
<?php if (!$history): ?><tr><td colspan="6">Belum ada catatan pengambilan.</td></tr><?php endif ?>
</tbody></table>
</div></div></section>
<?= $this->endSection() ?>