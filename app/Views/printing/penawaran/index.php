<?= $this->extend('layout/template') ?>
<?= $this->section('konten') ?>
<section class="content"><div class="container-fluid">
<form class="form-inline mb-3"><input name="q" class="form-control" value="<?= esc($q) ?>" placeholder="Nomor, konsumen, atau tema" aria-label="Cari penawaran"><button class="btn btn-secondary ml-2">Cari</button>
<?php if ($canEdit): ?><a class="btn btn-primary ml-2" href="<?= site_url('printing/penawaran/baru') ?>">Buat Penawaran</a><?php endif ?></form>
<table class="table"><thead><tr><th>Nomor</th><th>Konsumen</th><th>Berlaku sampai</th><th>Total (Rp)</th><th>Status</th></tr></thead><tbody>
<?php foreach ($rows as $row): ?><tr><td><a href="<?= site_url('printing/penawaran/detail/' . $row['id']) ?>"><?= esc($row['no_penawaran']) ?></a></td><td><?= esc($row['nama']) ?></td><td><?= esc($row['berlaku_sampai']) ?></td><td><?= esc($row['total']) ?></td><td><?= $row['replacement'] ? 'Digantikan' : (\App\Libraries\PrintingOfferService::LABEL[\App\Libraries\PrintingOfferService::status($row)] ?? 'Legacy') ?></td></tr><?php endforeach ?>
</tbody></table>
<?php $query = static fn (int $p) => '?' . http_build_query(['q' => $q, 'page' => $p]); ?>
<?php if ($page > 1): ?><a href="<?= esc($query($page - 1)) ?>">Sebelumnya</a><?php endif ?>
<?php if ($next): ?><a href="<?= esc($query($page + 1)) ?>">Berikutnya</a><?php endif ?>
</div></section>
<?= $this->endSection() ?>