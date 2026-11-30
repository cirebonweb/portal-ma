<?= $this->extend('layout/template') ?>
<?= $this->section('css') ?>
<?= $this->include('plugin/css_tabel') ?>
<link rel="stylesheet" href="<?= versi('plugin/select2/select2.min.css') ?>">
<?= $this->endSection() ?>
<?= $this->section('konten') ?>
<section class="content"><div class="container-fluid"><div class="alert alert-info">Tarif development, bukan harga operasional resmi. Tarif harus lebih besar dari HPP. Transaksi lama memakai snapshot sendiri.</div><div class="row">
<?php foreach (['Tipe' => ['Harga Tipe', 'konsumen_tipe_id', 'Tipe konsumen'], 'Khusus' => ['Harga Khusus', 'konsumen_id', 'Konsumen terdaftar']] as $key => [$title, $owner, $label]): ?>
<div class="col-lg-6"><div class="card"><div class="card-header"><?= $title ?><button id="add<?= $key ?>" class="btn btn-sm btn-primary float-right">Tambah</button></div><div class="card-body">
<label for="filter<?= $key ?>"><?= $label ?></label><select id="filter<?= $key ?>" class="form-control mb-2"><option value="">Semua</option></select>
<div class="table-responsive"><table id="tabel<?= $key ?>" class="table table-bordered"><thead><tr><th>ID</th><th><?= $label ?></th><th>Produk</th><th>Harga dasar</th><th>Tarif</th><th>Aksi</th></tr></thead></table></div>
</div></div></div>
<div id="modal<?= $key ?>" class="modal fade" tabindex="-1"><div class="modal-dialog"><div class="modal-content"><form id="form<?= $key ?>"><div class="modal-header"><h5><?= $title ?></h5></div><div class="modal-body"><input type="hidden" name="id">
<label for="owner<?= $key ?>"><?= $label ?></label><select id="owner<?= $key ?>" name="<?= $owner ?>" class="form-control mb-3" required></select>
<label for="produk<?= $key ?>">Produk aktif</label><select id="produk<?= $key ?>" name="produk_id" class="form-control mb-3" required></select>
<label for="harga<?= $key ?>">Tarif (rupiah)</label><input id="harga<?= $key ?>" name="harga" type="number" step="1" min="1" max="4294967295" class="form-control" required>
</div><div class="modal-footer"><button type="submit" class="btn btn-primary">Simpan</button><button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button></div></form></div></div></div>
<?php endforeach ?>
</div></div></section>
<?= $this->endSection() ?>
<?= $this->section('js') ?>
<?= $this->include('plugin/js_tabel_form') ?>
<script src="<?= versi('plugin/select2/select2.min.js') ?>" defer></script>
<script>const hargaBase = <?= json_encode(site_url('printing')) ?>;</script>
<script src="<?= versi('js/printing/harga.js') ?>" defer></script>
<?= $this->endSection() ?>