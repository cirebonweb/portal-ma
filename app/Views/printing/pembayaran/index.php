<?= $this->extend('layout/template') ?>
<?= $this->section('css') ?><?= $this->include('plugin/css_tabel') ?><?= $this->endSection() ?>
<?= $this->section('konten') ?>
<section class="content"><div class="container-fluid"><div class="card"><div class="card-body">
<?php if ((new \App\Libraries\PrintingAccess())->allows('printing.h08', auth()->user())): ?>
<form action="<?= site_url('printing/pembayaran/cari') ?>" class="form-inline mb-3"><label for="paymentNota" class="mr-2">Bayar nota berdasarkan nomor</label><input id="paymentNota" name="no_nota" maxlength="10" required class="form-control mr-2"><button class="btn btn-primary">Buka</button></form>
<?php endif ?>
<?php $refundAccess = new \App\Libraries\PrintingAccess(); if ($refundAccess->allows('printing.h10', auth()->user()) || $refundAccess->allows('printing.h11', auth()->user())): ?>
<form action="<?= site_url('printing/pembayaran/refund') ?>" class="form-inline mb-3"><label for="refundNota" class="mr-2">Catat refund berdasarkan nomor nota</label><input id="refundNota" name="no_nota" maxlength="10" required class="form-control mr-2"><button class="btn btn-secondary">Buka refund</button></form>
<?php endif ?>
<div class="row mb-3">
<?php foreach (['awal'=>'Tanggal awal','akhir'=>'Tanggal akhir'] as $field=>$label): ?><div class="col"><label for="<?= $field ?>"><?= $label ?></label><input id="<?= $field ?>" type="date" class="form-control payment-filter"></div><?php endforeach ?>
<?php foreach (['shift'=>['Legacy','Shift 1','Shift 2'],'metode_bayar'=>\App\Libraries\PrintingPaymentService::METHODS,'status_bayar'=>[1=>'Belum Lunas',2=>'Lunas']] as $field=>$options): ?><div class="col"><label for="<?= $field ?>"><?= esc(str_replace('_',' ',$field)) ?></label><select id="<?= $field ?>" class="form-control payment-filter"><option value="">Semua</option><?php foreach ($options as $value=>$label): ?><option value="<?= $value ?>"><?= esc($label) ?></option><?php endforeach ?></select></div><?php endforeach ?>
</div><div class="table-responsive"><table id="paymentTable" data-url="<?= site_url('printing/pembayaran/tabel') ?>" class="table table-bordered"><thead><tr><?php foreach (['Nota','Konsumen','Tanggal','Shift','Urutan','Metode','Terima','Kembali','Bayar','Status saat bayar','Petugas','Waktu input','Bukti'] as $label): ?><th><?= esc($label) ?></th><?php endforeach ?></tr></thead></table></div>
</div></div></div></section>
<?= $this->endSection() ?>
<?= $this->section('js') ?><?= $this->include('plugin/js_tabel_form') ?><script src="<?= versi('js/printing/payment.js') ?>" defer></script><?= $this->endSection() ?>