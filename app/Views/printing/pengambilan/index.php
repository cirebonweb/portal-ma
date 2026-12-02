<?= $this->extend('layout/template') ?>
<?= $this->section('konten') ?>
<section class="content"><div class="container-fluid card"><div class="card-body">
<form method="get" action="<?= site_url('printing/pengambilan') ?>" class="form-inline mb-3">
    <label class="mr-2" for="pickup-search">Nomor nota, konsumen, atau tema</label>
    <input id="pickup-search" name="q" maxlength="100" value="<?= esc($q) ?>" class="form-control mr-2">
    <button class="btn btn-primary">Cari</button>
</form>
<?php if ($lookup): ?><h2 class="h5">Produksi dan riwayat berdasarkan nomor nota</h2><ul>
<?php foreach ($lookup as $note): ?><li><a href="<?= site_url('printing/pengambilan/nota/' . $note['id']) ?>"><?= esc($note['no_nota'] . ' — ' . $note['konsumen']) ?></a></li><?php endforeach ?>
</ul><?php endif ?>
<table class="table"><thead><tr><th>Nota</th><th>Konsumen</th><th>Item</th><th>Sisa siap</th></tr></thead><tbody>
<?php foreach ($rows as $row): ?>
<tr><td><a href="<?= site_url('printing/pengambilan/nota/' . $row['id']) ?>"><?= esc($row['no_nota']) ?></a></td><td><?= esc($row['konsumen']) ?></td><td><?= esc($row['kode'] . ' — ' . $row['tema']) ?></td><td><?= esc($row['sisa']) ?></td></tr>
<?php endforeach ?>
<?php if (!$rows): ?><tr><td colspan="4">Tidak ada barang siap diambil.</td></tr><?php endif ?>
</tbody></table>
<?php if ($page > 1): ?><a class="btn btn-secondary" href="<?= esc(current_url() . '?' . http_build_query(['q' => $q, 'page' => $page - 1])) ?>">Sebelumnya</a><?php endif ?>
<?php if ($next): ?><a class="btn btn-secondary" href="<?= esc(current_url() . '?' . http_build_query(['q' => $q, 'page' => $page + 1])) ?>">Berikutnya</a><?php endif ?>
</div></div></section>
<?= $this->endSection() ?>