<?= $this->extend('layout/template') ?>
<?= $this->section('css') ?>
<?= $this->include('plugin/css_tabel') ?>
<link rel="stylesheet" href="<?= versi('plugin/select2/select2.min.css') ?>">
<?= $this->endSection() ?>
<?= $this->section('konten') ?>
<section class="content"><div class="container-fluid"><div class="row">
<div class="col-md-4"><div class="card"><div class="card-header">Finishing <?php if ($canManage): ?><button id="addFinishing" class="btn btn-sm btn-primary float-right">Tambah</button><?php endif ?></div><div class="card-body">
<table id="tabelFinishing" class="table table-bordered"><thead><tr><th>ID</th><th>Nama</th><th>Status</th><th>Aksi</th></tr></thead></table>
</div></div></div><div class="col-md-8"><div class="card"><div class="card-header">Produk <?php if ($canManage): ?><button id="addProduk" class="btn btn-sm btn-primary float-right">Tambah</button><?php endif ?></div><div class="card-body">
<label for="filter_kategori">Kategori</label><select id="filter_kategori" class="form-control"><option value="">Semua</option><option value="0">Cetak</option><option value="1">Jasa</option></select>
<label for="filter_status">Status</label><select id="filter_status" class="form-control mb-2"><option value="">Semua</option><option value="1">Aktif</option><option value="0">Nonaktif</option></select>
<table id="tabelProduk" class="table table-bordered"><thead><tr><th>ID</th><th>Kategori</th><th>Nama</th><th>Rumus</th><th>Harga</th><th>Potongan promo</th><th>Status</th><th>Aksi</th></tr></thead></table>
</div></div></div></div></div></section>
<?php if ($canManage): ?>
<div id="modalFinishing" class="modal fade" tabindex="-1"><div class="modal-dialog"><div class="modal-content"><form id="formFinishing"><div class="modal-header"><h5>Finishing</h5></div><div class="modal-body"><input type="hidden" name="id"><label>Nama<input name="nama" class="form-control" required maxlength="100"></label><label>Status<select name="status" class="form-control"><option value="1">Aktif</option><option value="0">Nonaktif</option></select></label></div><div class="modal-footer"><button type="submit" class="btn btn-primary">Simpan</button><button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button></div></form></div></div></div>
<div id="modalProduk" class="modal fade" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content"><form id="formProduk"><div class="modal-header"><h5>Produk</h5></div><div class="modal-body"><input type="hidden" name="id"><div class="row">
<div class="col-md-6 mb-3"><label for="nama">Nama</label><input id="nama" name="nama" class="form-control" maxlength="100" required></div>
<?php foreach (['kategori' => ['Kategori', ['0' => 'Cetak', '1' => 'Jasa']], 'rumus' => ['Rumus', ['0' => 'Luas', '1' => 'Qty']], 'status' => ['Status', ['1' => 'Aktif', '0' => 'Nonaktif']], 'unggulan' => ['Unggulan', ['0' => 'Tidak', '1' => 'Ya']]] as $field => [$label, $choices]): ?>
<div class="col-md-6 mb-3"><label for="<?= $field ?>"><?= $label ?></label><select id="<?= $field ?>" name="<?= $field ?>" class="form-control" required><?php foreach ($choices as $value => $text): ?><option value="<?= $value ?>"><?= $text ?></option><?php endforeach ?></select></div>
<?php endforeach ?>
<?php foreach (['bahan_jenis_id' => 'Bahan produksi (opsional)', 'material_jenis_id' => 'Material (opsional)'] as $field => $label): ?>
<div class="col-md-6 mb-3"><label for="<?= $field ?>"><?= $label ?></label><select id="<?= $field ?>" name="<?= $field ?>" class="form-control"></select></div>
<?php endforeach ?>
<?php foreach (['lebar' => ['Lebar default', '0.01', '999.99'], 'panjang' => ['Panjang default', '0.01', '999.99'], 'hpp' => ['HPP', '1', '4294967295'], 'harga' => ['Harga dasar', '1', '4294967295'], 'promo' => ['Potongan promo (rupiah)', '1', '4294967295']] as $field => [$label, $step, $max]): ?>
<div class="col-md-6 mb-3"><label for="<?= $field ?>"><?= $label ?></label><input id="<?= $field ?>" name="<?= $field ?>" type="number" class="form-control" step="<?= $step ?>" min="<?= $field === 'harga' ? 1 : 0 ?>" max="<?= $max ?>" <?= $field !== 'promo' ? 'required value="0"' : '' ?>></div>
<?php endforeach ?>
<?php foreach (['promo_awal' => 'Promo awal', 'promo_akhir' => 'Promo akhir'] as $field => $label): ?><div class="col-md-6 mb-3"><label for="<?= $field ?>"><?= $label ?></label><input id="<?= $field ?>" name="<?= $field ?>" type="date" class="form-control"></div><?php endforeach ?>
</div><p class="text-muted">Harga dasar dan harga setelah potongan promo wajib lebih besar dari HPP. Tidak mengubah snapshot transaksi lama.</p></div><div class="modal-footer"><button type="submit" class="btn btn-primary">Simpan</button><button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button></div></form></div></div></div>
<?php endif ?>
<?= $this->endSection() ?>
<?= $this->section('js') ?>
<?= $this->include('plugin/js_tabel_form') ?>
<script src="<?= versi('plugin/select2/select2.min.js') ?>" defer></script>
<script>const produkUrl = <?= json_encode(site_url('printing/produk')) ?>, finishingUrl = <?= json_encode(site_url('printing/finishing')) ?>, bahanUrl = <?= json_encode(site_url('printing/bahan-jenis')) ?>;</script>
<script src="<?= versi('js/printing/produk.js') ?>" defer></script>
<?= $this->endSection() ?>