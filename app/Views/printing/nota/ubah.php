<?= $this->extend('layout/template') ?>
<?= $this->section('konten') ?>
<section class="content"><div class="container-fluid"><div class="card"><div class="card-body">
<p>Nota <?= esc($header['no_nota']) ?> · <?= esc($header['tgl_nota']) ?>. Item lama mengikuti snapshot transaksi.</p>
<form id="editNota" method="post" action="<?= site_url('printing/nota/ubah/' . $header['id']) ?>">
<?= csrf_field() ?><input type="hidden" name="revision" value="<?= esc($revision, 'attr') ?>">
<div id="editItems">
<?php foreach ($items as $item): ?>
<fieldset class="border p-2 mb-2" data-item="<?= esc($item['id'], 'attr') ?>"><legend class="h6"><?= esc($item['kode']) ?></legend>
<label>Tema <input name="tema" required maxlength="255" value="<?= esc($item['tema'], 'attr') ?>"></label>
<label>Qty <input name="qty" inputmode="decimal" required value="<?= esc($item['qty'], 'attr') ?>"></label>
<?php foreach (['lebar', 'panjang'] as $axis): ?><label><?= ucfirst($axis) ?> <input name="<?= $axis ?>" inputmode="decimal" value="<?= esc($item[$axis], 'attr') ?>" <?= (int) $item['rumus_snapshot'] !== 0 ? 'readonly' : '' ?>></label><?php endforeach ?>
<label>Target <input type="date" name="target_selesai" value="<?= esc($item['target_selesai'] ?? '', 'attr') ?>"></label>
<?php if ($item['finishing_id'] === null): ?><label>Finishing custom <input name="finishing_custom" maxlength="255" value="<?= esc($item['finishing_custom'] ?? '', 'attr') ?>"></label><?php endif ?>
<button type="button" class="btn btn-sm btn-outline-danger remove-item">Lepas item</button></fieldset>
<?php endforeach ?>
</div>
<button type="button" class="btn btn-outline-primary" id="addEditItem">Tambah item</button>
<p><label><input type="checkbox" name="ubah_diskon" value="1"> Tetapkan ulang diskon</label>
<label>Mode <select name="diskon_mode"><option value="nominal">Nominal</option><option value="persen">Persen</option></select></label>
<label>Diskon <input name="diskon" inputmode="decimal" value="<?= esc($header['diskon_nominal'], 'attr') ?>"></label></p>
<?php if ($canApprove): ?><label><input type="checkbox" name="konfirmasi_h07" value="1"> Konfirmasi validasi ulang H07</label><?php endif ?>
<?php if ($canDetach && $layouts): ?><label><input type="checkbox" name="konfirmasi_h12" value="1"> Konfirmasi H12: layout terdampak belum diproses dan boleh dilepas</label><?php endif ?>
<?php if ($canBefore || $canAfter): ?>
<fieldset class="border p-2 mb-2" id="editRefund"><legend class="h6">Refund aktual saat perubahan ini (opsional)</legend>
<label><input type="checkbox" name="refund_aktual" value="1"> Uang benar-benar telah dikembalikan</label>
<label>Via <select name="refund_laporan"><option value="">Pilih laporan/cara</option>
<?php if ($canBefore): foreach ($reports as $report): ?><option value="<?= esc($report['id'], 'attr') ?>"><?= esc($report['tanggal']) ?> · Shift <?= esc($report['shift']) ?></option><?php endforeach; endif ?>
<?php if ($canAfter): ?><option value="0">H11 — tanpa laporan CS</option><?php endif ?></select></label>
<label>Nominal <input name="refund_nominal" inputmode="numeric"></label><label>Metode <select name="refund_metode"><option value="0">Tunai</option><option value="1">Transfer</option><option value="2">QRIS</option></select></label>
<label>Alasan <input name="refund_alasan" maxlength="255"></label></fieldset>
<?php endif ?>
<button id="previewEdit" type="button" class="btn btn-secondary">Preview perubahan</button>
<button type="submit" class="btn btn-primary" disabled>Simpan perubahan</button>
<pre id="editSummary" class="mt-2" role="status"></pre></form>
<template id="editItemTemplate"><fieldset class="border p-2 mb-2" data-item=""><legend class="h6">Item baru</legend>
<label>Produk aktif <select name="produk_id" required><option value="">Pilih</option>
<?php foreach ($products as $product): ?><option value="<?= esc($product['id'], 'attr') ?>" data-lebar="<?= esc($product['lebar'], 'attr') ?>" data-panjang="<?= esc($product['panjang'], 'attr') ?>" data-rumus="<?= esc($product['rumus'], 'attr') ?>"><?= esc($product['nama']) ?></option><?php endforeach ?>
</select></label><label>Tema <input name="tema" required maxlength="255"></label><label>Qty <input name="qty" inputmode="numeric" value="1" required></label>
<label>Lebar <input name="lebar" inputmode="decimal" required></label><label>Panjang <input name="panjang" inputmode="decimal" required></label>
<label>Finishing custom <input name="finishing_custom" maxlength="255"></label><label>Target <input name="target_selesai" type="date"></label>
<label><input name="harga_min" type="checkbox" value="1"> Harga minimum</label>
<button type="button" class="btn btn-sm btn-outline-danger remove-item">Lepas item</button></fieldset></template>
</div></div></div></section>
<?= $this->endSection() ?>
<?= $this->section('js') ?><script src="<?= versi('js/printing/nota-ubah.js') ?>" defer></script><?= $this->endSection() ?>