<?= $this->extend('layout/template') ?>
<?= $this->section('konten') ?>
<section class="content"><div class="container-fluid"><div class="card"><div class="card-body">
<p>Pembayaran ke-<?= esc($payment['urutan']) ?>, tercatat <?= esc($payment['tgl_bayar']) ?>, dibayar Rp<?= esc($payment['uang_bayar']) ?>.</p>
<p>Laporan harus terbuka. Untuk kesalahan nominal, hapus pembayaran salah, lalu input ulang melalui penerimaan normal.</p>
<?php foreach (['metode' => 'Koreksi metode', 'hapus' => 'Hapus pembayaran salah'] as $action => $title): ?>
<form action="<?= site_url('printing/pembayaran/koreksi/' . $payment['id']) ?>" method="post" enctype="multipart/form-data" class="printing-mutation mb-4">
<?= csrf_field() ?>
<?php foreach (['aksi' => $action, 'revision' => $revision, 'nota_id' => $payment['nota_id'], 'laporan_id' => $entry['laporan_id']] as $field => $value): ?>
<input type="hidden" name="<?= $field ?>" value="<?= esc($value, 'attr') ?>">
<?php endforeach ?>
<?php if ($action === 'metode'): ?>
<label for="metode-baru">Metode tujuan</label><select name="metode_bayar" id="metode-baru" class="form-control" required><option value="">Pilih</option>
<?php foreach (\App\Libraries\PrintingPaymentService::METHODS as $code => $method): ?><?php if ($code === (int) $payment['metode_bayar']) continue; ?><option value="<?= $code ?>"><?= esc($method) ?></option><?php endforeach ?>
</select><label for="bukti-baru">Bukti baru untuk Transfer/QRIS</label><input type="file" name="bukti_bayar" id="bukti-baru" class="form-control" accept="image/jpeg,image/png">
<?php endif ?>
<label for="alasan-<?= $action ?>">Alasan koreksi</label><textarea class="form-control" name="alasan" id="alasan-<?= $action ?>" maxlength="255" required></textarea>
<button type="submit" class="btn btn-primary mt-2"><?= $title ?></button><p class="mutation-message" role="status"></p>
</form>
<?php endforeach ?>
</div></div></div></section>
<?= $this->endSection() ?>
<?= $this->section('js') ?><script src="<?= versi('js/printing/mutation.js') ?>" defer></script><?= $this->endSection() ?>