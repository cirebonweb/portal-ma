<?= $this->extend('layout/template') ?>
<?= $this->section('css') ?><?= $this->include('plugin/css_tabel') ?><?= $this->endSection() ?>
<?= $this->section('konten') ?>
<section class="content"><div class="container-fluid"><div class="card"><div class="card-header">Nota resmi <?php if ((new \App\Libraries\PrintingAccess())->allows('printing.h03', auth()->user())): ?><a href="<?= site_url('printing/nota/baru') ?>" class="btn btn-primary float-right">Buat Nota</a><?php endif ?></div><div class="card-body">
<div class="row mb-3">
<?php foreach (['awal' => 'Tanggal awal', 'akhir' => 'Tanggal akhir'] as $key => $label): ?><div class="col-md-3"><label for="tanggal_<?= $key ?>"><?= $label ?></label><input type="date" id="tanggal_<?= $key ?>" class="form-control nota-filter"></div><?php endforeach ?>
<?php foreach (['nota' => \App\Controllers\Printing\Nota::STATUS_NOTA, 'barang' => \App\Controllers\Printing\Nota::STATUS_BARANG] as $key => $values): ?><div class="col-md-3"><label for="filter_<?= $key ?>">Status <?= $key ?></label><select id="filter_<?= $key ?>" class="form-control nota-filter"><option value="">Semua</option><?php foreach ($values as $value => $label): ?><option value="<?= $value ?>"><?= $label ?></option><?php endforeach ?></select></div><?php endforeach ?>
</div><div class="table-responsive"><table id="tabelNota" class="table table-bordered"><thead><tr><?php foreach (['Nomor', 'Tanggal', 'Konsumen', 'Subtotal', 'Diskon efektif', 'Total', 'Bayar', 'Sisa', 'Kelebihan bayar', 'Nota', 'Barang'] as $label): ?><th><?= $label ?></th><?php endforeach ?></tr></thead></table></div>
</div></div></div></section>
<?= $this->endSection() ?>
<?= $this->section('js') ?><?= $this->include('plugin/js_tabel_form') ?>
<script>const notaUrl = <?= json_encode(site_url('printing/nota')) ?>;</script>
<script src="<?= versi('js/printing/nota-list.js') ?>" defer></script>
<?= $this->endSection() ?>