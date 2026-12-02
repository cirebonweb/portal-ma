<?= $this->extend('layout/template') ?>
<?= $this->section('konten') ?>
<section class="content"><div class="container-fluid">
<a href="<?= site_url('printing/penawaran') ?>">Daftar Penawaran</a>
<?php foreach (['offerError' => 'danger', 'offerSuccess' => 'success'] as $key => $style): ?>
<?php if ($message = session()->getFlashdata($key)): ?><div class="alert alert-<?= $style ?>"><?= esc($message) ?></div><?php endif ?>
<?php endforeach ?>
<h2><?= esc($header['no_penawaran']) ?></h2>
<p><?= esc($consumer['nama']) ?> · <?= esc($header['tgl_penawaran']) ?> sampai <?= esc($header['berlaku_sampai']) ?> (inklusif) · <?= \App\Libraries\PrintingOfferService::LABEL[$status] ?? 'Legacy' ?></p>
<?php if ($replacement): ?><p>Digantikan oleh <a href="<?= site_url('printing/penawaran/detail/' . $replacement) ?>">Penawaran pengganti</a>.</p><?php endif ?>
<?php if ($header['menggantikan_id']): ?><p><a href="<?= site_url('printing/penawaran/detail/' . $header['menggantikan_id']) ?>">Penawaran sebelumnya</a></p><?php endif ?>
<?php if ($nota): ?><p>Nota resmi: <?= esc($nota['no_nota']) ?></p><?php endif ?>
<table class="table"><thead><tr><th>Produk / tema</th><th>Qty / ukuran</th><th>Finishing</th><th>Harga</th><th>Promo</th><th>Jumlah</th><th>Alokasi diskon</th></tr></thead><tbody>
<?php foreach ($items as $i): ?><tr><td><?= esc($i['produk_id'] . ' / ' . $i['tema']) ?></td><td><?= esc($i['qty'] . ' / ' . $i['lebar'] . ' × ' . $i['panjang']) ?></td><td><?= esc($i['finishing_custom'] ?? $i['finishing_id'] ?? '—') ?></td><td><?= esc($i['harga']) ?></td><td><?= esc($i['promo_nominal']) ?></td><td><?= esc($i['jumlah']) ?></td><td><?= esc($i['alokasi_diskon']) ?></td></tr><?php endforeach ?>
</tbody></table>
<p>Subtotal Rp<?= esc($header['subtotal']) ?> · Diskon <?= esc($header['diskon_persen']) ?>% / Rp<?= esc($header['diskon_nominal']) ?> · Efektif Rp<?= esc($header['diskon_efektif']) ?> · <strong>Total Rp<?= esc($header['total']) ?></strong></p>
<?php if (!$replacement && $canEdit && in_array($status, [0,1,2], true)): ?><a class="btn btn-secondary" href="<?= site_url('printing/penawaran/revisi/' . $header['id']) ?>">Revisi</a><?php endif ?>
<?php if ($header['diskon_validasi_user_id'] !== null): ?><p>H07: pengguna #<?= esc($header['diskon_validasi_user_id']) ?> · <?= esc($header['diskon_validasi_at']) ?></p><?php endif ?>
<?php if (!$replacement && $canH07 && $needsH07 && in_array($status, [0,1], true)): ?>
<form method="post" class="mt-3" action="<?= site_url('printing/penawaran/detail/' . $header['id'] . '/validasi-diskon') ?>">
<?= csrf_field() ?><input type="hidden" name="revision" value="<?= esc($revision) ?>">
<label><input type="checkbox" name="konfirmasi_h07" value="1" required> Saya memvalidasi diskon khusus/100% untuk rincian dan total ini.</label>
<button class="btn btn-secondary">Validasi H07</button>
</form>
<?php endif ?>
<?php if (!$replacement && $canDecide && in_array($status, [0,1], true)): ?>
<form method="post" class="mt-3">
<?= csrf_field() ?><input type="hidden" name="revision" value="<?= esc($revision) ?>">
<?php foreach ($status === 0 ? ['setujui' => 'Setujui', 'tolak' => 'Tolak'] : ['konversi' => 'Konversi ke Nota'] as $path => $label): ?>
<button class="btn btn-primary" formaction="<?= site_url('printing/penawaran/detail/' . $header['id'] . '/' . $path) ?>"><?= $label ?></button>
<?php endforeach ?></form><?php endif ?>
</div></section>
<?= $this->endSection() ?>