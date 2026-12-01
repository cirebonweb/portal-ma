<?= $this->extend('layout/template') ?>
<?= $this->section('konten') ?>
<section class="content"><div class="container-fluid"><div class="card"><div class="card-body table-responsive">
<p><a href="<?= site_url('printing/laporan') ?>">Laporan Harian</a></p>
<?= view('printing/laporan/log', ['logs' => $logs]) ?>
<?php if ($next !== null): ?><a href="<?= site_url('printing/log-laporan?sebelum=' . $next) ?>">Riwayat lebih lama</a><?php endif ?>
</div></div></div></section>
<?= $this->endSection() ?>