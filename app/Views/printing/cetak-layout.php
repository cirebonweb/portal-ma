<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= esc($title) ?></title>
<link rel="stylesheet" href="<?= esc(base_url('css/printing/document.css'), 'attr') ?>">
<style>@page { size: A4 <?= $landscape ? 'landscape' : 'portrait' ?>; margin: 10mm; }</style></head><body>
<nav class="screen"><a href="<?= esc($back, 'attr') ?>">Kembali</a> <button type="button" onclick="window.print()">Cetak</button><?= $this->renderSection('opsi') ?></nav>
<header><div><?php $company = config('Printing'); ?><h2><?= esc($company->namaPerusahaan) ?></h2><p class="lines"><?= esc($company->alamatPerusahaan) ?></p><p><?= esc($company->kontakPerusahaan) ?></p></div>
<div><h1><?= esc($title) ?></h1><?= $this->renderSection('identitas') ?></div></header>
<?= $this->renderSection('dokumen') ?>
</body></html>