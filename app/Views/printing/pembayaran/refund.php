<?= $this->extend('layout/template') ?>
<?= $this->section('konten') ?>
<section class="content"><div class="container-fluid"><div class="card"><div class="card-body">
<p>Nota <?= esc($nota['no_nota']) ?> · Kelebihan bayar aktual Rp<?= esc($nota['kelebihan_bayar']) ?></p>
<p>Catat hanya uang yang telah dikembalikan. Gunakan satu laporan yang terkait untuk H10; gunakan H11 tanpa laporan CS setelah setor atau pada hari berikutnya.</p>
<?php if (!$bases): ?><p>Tidak ada dasar refund terverifikasi dari perubahan nota.</p><?php endif ?>
<?php foreach ($bases as $basis): ?>
<div class="border rounded p-3 mb-3" id="dasar-<?= esc($basis['id'], 'attr') ?>">
<h2 class="h6">Dasar #<?= esc($basis['id']) ?> · <?= esc($basis['created_at']) ?></h2>
<p>Tambahan kelebihan Rp<?= esc($basis['nominal']) ?> · Refund tercatat Rp<?= esc($basis['refunded']) ?> · Maksimum sekarang Rp<?= esc($basis['maximum']) ?></p>
<?php if ($basis['maximum'] > 0 && (int) $nota['status_nota'] !== 3): ?>
<form class="printing-mutation" action="<?= site_url('printing/pembayaran/refund/' . $nota['id']) ?>" method="post">
<?= csrf_field() ?><input type="hidden" name="dasar_id" value="<?= esc($basis['id'], 'attr') ?>"><input type="hidden" name="revision" value="<?= esc($basis['revision'], 'attr') ?>">
<label>Nominal <input class="form-control" name="nominal" type="number" min="1" max="<?= esc($basis['maximum'], 'attr') ?>" required></label>
<label>Metode <select class="form-control" name="metode" required><?php foreach (\App\Libraries\PrintingPaymentService::METHODS as $code => $method): ?><option value="<?= $code ?>"><?= esc($method) ?></option><?php endforeach ?></select></label>
<label>Via <select class="form-control" name="laporan_id" required><option value="">Pilih</option>
<?php if ($canBefore && substr($basis['created_at'], 0, 10) === date('Y-m-d')): foreach ($reports as $report): ?><option value="<?= esc($report['id'], 'attr') ?>"><?= esc($report['tanggal']) ?> · Shift <?= esc($report['shift']) ?></option><?php endforeach; endif ?>
<?php if ($canAfter): ?><option value="0">H11 — tanpa laporan CS</option><?php endif ?></select></label>
<label>Alasan opsional <input class="form-control" name="alasan" maxlength="255"></label>
<label class="d-block"><input type="checkbox" name="aktual" value="1" required> Uang benar-benar telah dikembalikan</label>
<button class="btn btn-primary" type="submit">Catat refund</button><p class="mutation-message" role="status"></p>
</form>
<?php endif ?></div><?php endforeach ?>
</div></div></div></section>
<?= $this->endSection() ?>
<?= $this->section('js') ?><script src="<?= versi('js/printing/mutation.js') ?>" defer></script><?= $this->endSection() ?>