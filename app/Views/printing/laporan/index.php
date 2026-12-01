<?= $this->extend('layout/template') ?>
<?= $this->section('css') ?><?= $this->include('plugin/css_tabel') ?><?= $this->endSection() ?>
<?= $this->section('konten') ?>
<section class="content"><div class="container-fluid"><div class="card"><div class="card-body">
<a href="<?= site_url('printing/log-laporan') ?>">Riwayat Laporan</a>
<div class="row my-3">
<?php foreach (['awal'=>'Tanggal awal','akhir'=>'Tanggal akhir'] as $key => $label): ?>
<div class="col"><label for="<?= $key ?>"><?= $label ?></label><input id="<?= $key ?>" type="date" class="form-control report-filter"></div>
<?php endforeach ?>
<?php foreach (['shift'=>\App\Libraries\PrintingReportService::SHIFT,'status'=>\App\Libraries\PrintingReportService::STATUS] as $key => $options): ?>
<div class="col"><label for="<?= $key ?>"><?= ucfirst($key) ?></label><select id="<?= $key ?>" class="form-control report-filter"><option value="">Semua</option>
<?php foreach ($options as $value => $label): ?><option value="<?= $value ?>"><?= esc($label) ?></option><?php endforeach ?></select></div>
<?php endforeach ?>
</div>
<div class="table-responsive"><table id="reportTable" data-url="<?= site_url('printing/laporan/tabel') ?>" class="table table-bordered"><thead><tr>
<?php foreach (['Tanggal','Shift','Status','Bruto','Pendapatan neto','Setoran aktual','Menyerahkan','Menerima','Mengetahui'] as $label): ?><th><?= $label ?></th><?php endforeach ?>
</tr></thead></table></div>
</div></div></div></section>
<?= $this->endSection() ?>
<?= $this->section('js') ?><?= $this->include('plugin/js_tabel_form') ?><script src="<?= versi('js/printing/report.js') ?>" defer></script><?= $this->endSection() ?>