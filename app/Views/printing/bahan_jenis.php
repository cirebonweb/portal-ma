<?= $this->extend('layout/template') ?>
<?= $this->section('css') ?>
<?= $this->include('plugin/css_tabel') ?>
<link rel="stylesheet" href="<?= versi('plugin/select2/select2.min.css') ?>">
<?= $this->endSection() ?>
<?= $this->section('konten') ?>
<section class="content"><div class="container-fluid"><div class="row">
<div class="col-md-4"><div class="card"><div class="card-header">Tipe Mesin <button id="addMesin" class="btn btn-sm btn-primary float-right">Tambah</button></div><div class="card-body">
<table id="tabelMesin" class="table table-bordered"><thead><tr><th>ID</th><th>Nama</th><th>Aksi</th></tr></thead></table>
</div></div></div>
<div class="col-md-8"><div class="card"><div class="card-header">Jenis Bahan <button id="addBahan" class="btn btn-sm btn-primary float-right">Tambah</button></div><div class="card-body">
<label for="filter_kategori">Kategori</label><select id="filter_kategori" class="form-control"><option value="">Semua</option><option value="0">Bahan produksi</option><option value="1">Material</option></select>
<label for="filter_mesin">Kompatibel tipe mesin</label><select id="filter_mesin" class="form-control mb-2"><option value="">Semua</option></select>
<table id="tabelBahan" class="table table-bordered"><thead><tr><th>ID</th><th>Kategori</th><th>Kode</th><th>Nama</th><th>GSM</th><th>Rumus</th><th>Aksi</th></tr></thead></table>
</div></div></div></div></div></section>
<div id="modalMesin" class="modal fade" tabindex="-1"><div class="modal-dialog"><div class="modal-content"><form id="formMesin"><div class="modal-header"><h5>Tipe Mesin</h5></div><div class="modal-body"><input type="hidden" name="id"><label>Nama<input name="nama" class="form-control" required maxlength="30"></label></div><div class="modal-footer"><button type="submit" class="btn btn-primary">Simpan</button><button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button></div></form></div></div></div>
<div id="modalBahan" class="modal fade" tabindex="-1"><div class="modal-dialog"><div class="modal-content"><form id="formBahan"><div class="modal-header"><h5>Jenis Bahan</h5></div><div class="modal-body"><input type="hidden" name="id">
<label for="kategori">Kategori</label><select id="kategori" name="kategori" class="form-control mb-3" required><option value="0">Bahan produksi</option><option value="1">Material</option></select>
<fieldset class="mb-3"><legend class="h6">Tipe mesin kompatibel (bahan produksi wajib)</legend><div id="mesin_tipe_id"></div></fieldset>
<label for="kode">Kode</label><input id="kode" name="kode" class="form-control mb-3" required maxlength="30">
<label for="nama">Nama</label><input id="nama" name="nama" class="form-control mb-3" required maxlength="100">
<label for="gsm">GSM</label><input id="gsm" name="gsm" type="number" min="0" max="65535" value="0" class="form-control mb-3" required>
<label for="rumus">Rumus</label><select id="rumus" name="rumus" class="form-control" required><option value="0">Luas</option><option value="1">Qty</option></select>
</div><div class="modal-footer"><button type="submit" class="btn btn-primary">Simpan</button><button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button></div></form></div></div></div>
<?= $this->endSection() ?>
<?= $this->section('js') ?>
<?= $this->include('plugin/js_tabel_form') ?>
<script src="<?= versi('plugin/select2/select2.min.js') ?>" defer></script>
<script>const bahanUrl = <?= json_encode(site_url('printing/bahan-jenis')) ?>, mesinUrl = <?= json_encode(site_url('printing/mesin-tipe')) ?>;</script>
<script src="<?= versi('js/printing/bahan_jenis.js') ?>" defer></script>
<?= $this->endSection() ?>