<?= $this->extend('layout/template') ?>
<?= $this->section('css') ?><?= $this->include('plugin/css_tabel') ?><link rel="stylesheet" href="<?= versi('plugin/select2/select2.min.css') ?>"><?= $this->endSection() ?>
<?= $this->section('konten') ?>
<section class="content"><div class="container-fluid"><form id="formNota"><div class="card"><div class="card-header">Nota baru — nomor diterbitkan saat simpan</div><div class="card-body">
<input type="hidden" id="submitToken" value="<?= esc($submitToken) ?>">
<?php if (isset($offer)): ?><div class="form-group"><label for="offerUntil">Berlaku sampai (inklusif)</label><input type="date" id="offerUntil" class="form-control" required value="<?= esc($offer['until']) ?>"></div><?php endif ?>
<div class="row"><div class="col-md-8"><label for="notaKonsumen">Konsumen terdaftar</label><select id="notaKonsumen" class="form-control" required></select></div><div class="col-md-4"><label for="notaTanggal">Tanggal nota</label><input id="notaTanggal" type="date" class="form-control" required value="<?= date('Y-m-d') ?>"></div></div>
<p class="text-muted mt-2">Form ini belum merupakan Draft atau nota resmi. Harga dihitung server dari master, tidak dapat diedit.</p>
<button type="button" id="addNotaItem" class="btn btn-secondary mb-2">Tambah item</button>
<div id="notaEditor"></div>
<div class="row"><div class="col-md-4"><label for="diskonMode">Diskon nota</label><select id="diskonMode" class="form-control"><option value="persen">Persen</option><option value="nominal">Nominal rupiah</option></select></div><div class="col-md-4"><label for="notaDiskon">Nilai diskon</label><input id="notaDiskon" type="number" class="form-control" min="0" step="0.01" value="0" required></div></div>
<div id="notaSummary" class="alert alert-info mt-3" aria-live="polite">Pilih konsumen dan isi item.</div>
<?php if (isset($offer)): ?><p>Diskon khusus/100% divalidasi secara terpisah pada detail Penawaran. Revisi dimulai dari nominal tersimpan; untuk menghitung ulang, pilih Persen, masukkan nilainya, dan periksa kalkulasi.</p><?php elseif ($canH07): ?><label><input type="checkbox" id="confirmH07"> Saya memvalidasi diskon khusus/100% untuk rincian dan total yang tampil saat ini (H07).</label><?php else: ?><p>Diskon khusus/100% hanya dapat disimpan oleh pengguna sesi berwenang H07; tidak menerima ID validator dari klien.</p><?php endif ?>
<div><button type="button" id="calculateNota" class="btn btn-secondary">Periksa kalkulasi</button> <button type="submit" id="saveNota" class="btn btn-primary" disabled>Simpan nota resmi</button> <a href="<?= site_url('printing/nota') ?>" class="btn btn-light">Kembali</a></div>
</div></div></form></div></section>
<template id="notaItemTemplate"><div class="card nota-item"><div class="card-header">Item <button type="button" class="btn btn-sm btn-danger float-right remove-item">Hapus</button></div><div class="card-body"><div class="row">
<div class="col-md-6"><label>Produk aktif</label><select class="form-control item-produk" required></select></div><div class="col-md-6"><label>Tema</label><input class="form-control item-tema" maxlength="255" required></div>
<div class="col-md-3"><label>Lebar</label><input type="number" class="form-control item-lebar" min="0" max="999.99" step="0.01" required></div><div class="col-md-3"><label>Panjang</label><input type="number" class="form-control item-panjang" min="0" max="999.99" step="0.01" required></div><div class="col-md-3"><label>Qty</label><input type="number" class="form-control item-qty" value="1" min="1" max="9999999" step="1" required></div><div class="col-md-3"><label>Target selesai (opsional)</label><input type="date" class="form-control item-target"></div>
<div class="col-md-6"><label>Finishing</label><select class="form-control item-finishing"></select></div><div class="col-md-6"><label>Finishing custom (tanpa pilihan master)</label><input class="form-control item-custom" maxlength="255"></div>
<div class="col-12"><label class="mt-2"><input type="checkbox" class="item-minimum"> Harga minimum (khusus rumus luas, total basis fisik ≤ 1)</label><p class="item-result text-muted"></p></div>
</div></div></div></template>
<?= $this->endSection() ?>
<?= $this->section('js') ?><?= $this->include('plugin/js_tabel_form') ?>
<script src="<?= versi('plugin/select2/select2.min.js') ?>" defer></script>
<script>const offerForm = <?= json_encode($offer ?? null, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
const printingUrl = <?= json_encode(site_url('printing')) ?>, notaUrl = <?= json_encode(isset($offer) ? site_url('printing/penawaran/' . ($offer['id'] === null ? 'baru' : 'revisi/' . $offer['id'])) : site_url('printing/nota')) ?>;</script>
<script src="<?= versi('js/printing/nota-form.js') ?>" defer></script>
<?= $this->endSection() ?>