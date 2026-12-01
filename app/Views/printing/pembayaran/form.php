<?= $this->extend('layout/template') ?>
<?= $this->section('konten') ?>
<section class="content"><div class="container-fluid"><div class="card"><div class="card-body">
<p><a href="<?= site_url('printing/pembayaran') ?>">Riwayat pembayaran</a><?php if (aksesModul('printing.nota')): ?> · <a href="<?= site_url('printing/nota/detail/' . $nota['id']) ?>">Detail nota</a><?php endif ?></p>
<h2 class="h5">Nota <?= esc($nota['no_nota']) ?></h2>
<dl class="row"><?php foreach (['total'=>'Total','bayar'=>'Bayar','sisa'=>'Sisa','kelebihan_bayar'=>'Kelebihan'] as $field=>$label): ?><dt class="col-sm-3"><?= $label ?></dt><dd class="col-sm-9">Rp<?= esc($nota[$field]) ?></dd><?php endforeach ?></dl>
<?php if (\App\Libraries\PrintingPaymentService::payable($nota)): ?>
<form id="paymentForm" method="post" action="<?= site_url('printing/pembayaran/simpan') ?>" enctype="multipart/form-data">
<?= csrf_field() ?><input type="hidden" name="nota_id" value="<?= esc($nota['id'], 'attr') ?>"><input type="hidden" name="submit_token" value="<?= esc($token, 'attr') ?>">
<div class="form-group"><label for="paymentDate">Tanggal transaksi sebenarnya</label><input class="form-control" type="date" name="tgl_bayar" id="paymentDate" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required></div>
<div class="form-group"><label for="paymentShift">Shift operasional saat input</label><select class="form-control" name="shift" id="paymentShift" required><option value="">Pilih</option><option value="1">Shift 1</option><option value="2">Shift 2</option></select></div>
<div class="form-group"><label for="paymentMethod">Metode</label><select class="form-control" name="metode_bayar" id="paymentMethod" required><?php foreach (\App\Libraries\PrintingPaymentService::METHODS as $id=>$method): ?><option value="<?= $id ?>"><?= $method ?></option><?php endforeach ?></select></div>
<div class="form-group"><label for="paymentReceived">Uang terima (Rp)</label><input class="form-control" id="paymentReceived" name="uang_terima" type="text" pattern="[0-9]{1,10}" inputmode="numeric" required></div>
<div class="form-group" id="paymentProofGroup" hidden><label for="paymentProof">Bukti JPG/PNG (maksimum 5 MB)</label><input class="form-control" type="file" id="paymentProof" name="bukti_bayar" accept=".png,.jpg,.jpeg"></div>
<p id="paymentMessage" role="status" aria-live="polite"></p><button class="btn btn-primary" type="submit">Simpan Pembayaran</button>
</form>
<?php else: ?><p>Nota tidak menerima pembayaran.</p><?php endif ?>
</div></div></div></section>
<?= $this->endSection() ?>
<?= $this->section('js') ?><?= $this->include('plugin/js_tabel_form') ?><script src="<?= versi('js/printing/payment.js') ?>" defer></script><?= $this->endSection() ?>