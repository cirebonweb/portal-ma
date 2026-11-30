<?= $this->extend('layout/template') ?>
<?= $this->section('css') ?>
<?= $this->include('plugin/css_tabel') ?>
<link rel="stylesheet" href="<?= versi('plugin/select2/select2.min.css') ?>">
<?= $this->endSection() ?>
<?= $this->section('konten') ?>
<section class="content"><div class="container-fluid"><div class="row">
<div class="col-md-4"><div class="card"><div class="card-header">Tipe Konsumen <button id="addTipe" class="btn btn-sm btn-primary float-right">Tambah</button></div><div class="card-body">
<table id="tabelTipe" class="table table-bordered"><thead><tr><th>ID</th><th>Nama</th><th>Aksi</th></tr></thead></table>
</div></div></div>
<div class="col-md-8"><div class="card"><div class="card-header">Konsumen <button id="addKonsumen" class="btn btn-sm btn-primary float-right">Tambah</button></div><div class="card-body">
<label for="filter_tipe">Filter tipe</label><select id="filter_tipe" class="form-control mb-2"><option value="">Semua tipe</option></select>
<table id="tabelKonsumen" class="table table-bordered"><thead><tr><th>ID</th><th>Tipe</th><th>Nama</th><th>Perusahaan</th><th>Divisi</th><th>Aksi</th></tr></thead></table>
</div></div></div></div></div></section>
<div id="modalTipe" class="modal fade" tabindex="-1"><div class="modal-dialog"><div class="modal-content"><form id="formTipe">
<div class="modal-header"><h5>Tipe Konsumen</h5></div><div class="modal-body"><input type="hidden" name="id"><label>Nama<input name="nama" class="form-control" required maxlength="30"></label></div>
<div class="modal-footer"><button type="submit" class="btn btn-primary">Simpan</button><button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button></div>
</form></div></div></div>
<div id="modalKonsumen" class="modal fade" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content"><form id="formKonsumen">
<div class="modal-header"><h5>Konsumen terdaftar</h5></div><div class="modal-body"><input type="hidden" name="id"><div class="row">
<div class="col-md-6 mb-3"><label for="konsumen_tipe_id">Tipe wajib</label><select id="konsumen_tipe_id" name="konsumen_tipe_id" class="form-control" required></select></div>
<div class="col-md-6 mb-3"><label for="divisi">Divisi</label><select id="divisi" name="divisi" class="form-control" required><option value="1">Printing</option><option value="0">Umum</option></select></div>
<?php foreach (['nama' => ['Nama',100], 'perusahaan' => ['Perusahaan',100], 'alamat' => ['Alamat',255], 'kota' => ['Kota',50], 'whatsapp' => ['WhatsApp',20], 'telegram_id' => ['Telegram',50], 'email' => ['Email',100]] as $field => [$label, $length]): ?>
<div class="col-md-6 mb-3"><label for="<?= $field ?>"><?= $label ?></label><input id="<?= $field ?>" name="<?= $field ?>" type="<?= $field === 'email' ? 'email' : 'text' ?>" class="form-control" maxlength="<?= $length ?>" <?= $field === 'nama' ? 'required' : '' ?>></div>
<?php endforeach ?>
</div></div><div class="modal-footer"><button type="submit" class="btn btn-primary">Simpan</button><button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button></div>
</form></div></div></div>
<?= $this->endSection() ?>
<?= $this->section('js') ?>
<?= $this->include('plugin/js_tabel_form') ?>
<script src="<?= versi('plugin/select2/select2.min.js') ?>" defer></script>
<script>const konsumenUrl = <?= json_encode(site_url('printing/konsumen')) ?>, tipeUrl = <?= json_encode(site_url('printing/konsumen-tipe')) ?>;</script>
<script src="<?= versi('js/printing/konsumen.js') ?>" defer></script>
<?= $this->endSection() ?>