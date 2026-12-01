<?= $this->extend('layout/template') ?>
<?= $this->section('konten') ?>
<section class="content"><div class="container-fluid"><div class="card"><div class="card-body">
<p>Batalkan nota <?= esc($header['no_nota']) ?>? Header dan nomor nota tetap tersimpan. Nota batal tidak dapat diaktifkan kembali.</p>
<form class="printing-mutation" method="post" action="<?= site_url('printing/nota/batal/' . $header['id']) ?>">
<?= csrf_field() ?><input type="hidden" name="revision" value="<?= esc($revision, 'attr') ?>">
<label for="alasan-batal">Alasan batal</label><textarea class="form-control" id="alasan-batal" name="alasan" maxlength="255" required></textarea>
<button type="submit" class="btn btn-danger mt-2">Batalkan nota</button><p class="mutation-message" role="status"></p>
</form></div></div></div></section>
<?= $this->endSection() ?>
<?= $this->section('js') ?><script src="<?= versi('js/printing/mutation.js') ?>" defer></script><?= $this->endSection() ?>