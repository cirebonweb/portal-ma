<?php
use App\Controllers\Printing\Nota;
$rupiah = static fn ($n) => 'Rp' . preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', (string) $n);
$months = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$max = max(1, max($days));
?>
<?= $this->extend('layout/template') ?>
<?= $this->section('konten') ?>
<section class="content"><div class="container-fluid">
<form class="form-inline mb-3" method="get" action="<?= site_url('printing/statistik') ?>">
<label for="salesYear" class="mr-2">Tahun</label><input class="form-control mr-3" id="salesYear" name="tahun" type="number" min="1000" max="9998" value="<?= $year ?>" required>
<label for="salesMonth" class="mr-2">Bulan</label><select class="form-control mr-3" id="salesMonth" name="bulan">
<?php foreach ($months as $number => $label): ?><option value="<?= $number ?>" <?= $number === $month ? 'selected' : '' ?>><?= $label ?></option><?php endforeach ?>
</select><button class="btn btn-primary">Tampilkan</button></form>
<div class="d-flex flex-wrap" id="salesCards">
<div class="card mr-2"><div class="card-body"><h2 class="h5">Total Penjualan</h2><p id="salesTotal" data-total="<?= $sales ?>"><?= $rupiah($sales) ?></p><p><?= $issued ?> nota terbit · <?= $valid ?> nota sah</p></div></div>
<?php foreach ($cards as $status => $card): ?><div class="card mr-2"><div class="card-body"><h2 class="h5"><?= Nota::STATUS_NOTA[$status] ?></h2><p><?= $rupiah($card['amount']) ?></p><p><?= $card['count'] ?> nota</p></div></div><?php endforeach ?>
</div>
<p>Nominal berdasarkan total nota sah, bukan penerimaan kas atau sisa piutang. Nota batal tidak menambah nominal.</p>
<h2 class="h5">Penjualan per tanggal — <?= $months[$month] ?> <?= $year ?></h2>
<div class="table-responsive"><table class="table table-sm" id="salesChart"><thead><tr><th>Tanggal</th><th>Penjualan</th><th class="w-50">Grafik batang</th></tr></thead><tbody>
<?php foreach ($days as $day => $amount): ?><tr><th scope="row"><?= $day ?></th><td><?= $rupiah($amount) ?></td><td><meter class="w-100" min="0" max="<?= $max ?>" value="<?= $amount ?>" aria-label="Penjualan tanggal <?= $day ?>"></meter></td></tr><?php endforeach ?>
</tbody></table></div></div></section>
<?= $this->endSection() ?>