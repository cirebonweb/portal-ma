<?php

$menus = config('CrbMenu')->menuApp;
$currentPath = trim((string) parse_url(current_url(), PHP_URL_PATH), '/');

$menuPath = static function (array $item): string {
    return trim((string) parse_url(site_url($item['url']), PHP_URL_PATH), '/');
};

$renderMenu = static function (array $items) use (&$renderMenu, $menuPath, $currentPath): void {
    foreach ($items as $item) {
        if (isset($item['children'])) {
            $children = array_values(array_filter(
                $item['children'],
                static fn (array $child): bool => isset($child['key']) && aksesMenu($child['key'])
            ));

            if ($children === []) {
                continue;
            }

            $active = false;
            foreach ($children as $child) {
                if (isset($child['url']) && $menuPath($child) === $currentPath) {
                    $active = true;
                    break;
                }
            }
            ?>
            <li class="nav-item<?= $active ? ' menu-open' : '' ?>">
                <a href="#" class="nav-link<?= $active ? ' active' : '' ?>">
                    <i class="nav-icon <?= esc($item['icon'] ?? 'bi bi-folder') ?>"></i>
                    <p><?= esc($item['label']) ?><i class="right bi bi-caret-left"></i></p>
                </a>
                <ul class="nav nav-treeview">
                    <?php $renderMenu($children); ?>
                </ul>
            </li>
            <?php
            continue;
        }

        if (! isset($item['key'], $item['url']) || ! aksesMenu($item['key'])) {
            continue;
        }

        $active = $menuPath($item) === $currentPath;
        ?>
        <li class="nav-item">
            <a href="<?= esc(site_url($item['url'])) ?>" class="nav-link<?= $active ? ' active' : '' ?>">
                <i class="nav-icon <?= esc($item['icon'] ?? 'bi bi-circle') ?>"></i>
                <p><?= esc($item['label']) ?></p>
            </a>
        </li>
        <?php
    }
};

$renderMenu($menus);
?>
<?php if ((new \App\Libraries\PrintingDevelopmentAccess())->allows(auth()->user())): ?>
<?php if (aksesModul('printing.laporan')): ?>
<li class="nav-item"><a class="nav-link" href="<?= site_url('printing/laporan') ?>"><i class="nav-icon bi bi-calendar-check"></i><p>Laporan Harian</p></a></li>
<li class="nav-item"><a class="nav-link" href="<?= site_url('printing/log-laporan') ?>"><i class="nav-icon bi bi-clock-history"></i><p>Riwayat Laporan</p></a></li>
<?php endif ?>
<?php if (aksesModul('printing.pembayaran')): ?><li class="nav-item"><a class="nav-link" href="<?= site_url('printing/pembayaran') ?>"><i class="nav-icon bi bi-cash"></i><p>Riwayat Pembayaran</p></a></li><?php endif ?>
<?php if (aksesModul('printing.pengambilan')): ?><li class="nav-item"><a class="nav-link" href="<?= site_url('printing/pengambilan') ?>"><i class="nav-icon bi bi-box-seam"></i><p>Pengambilan Barang</p></a></li><?php endif ?>
<li class="nav-header">MASTER PRINTING — DEVELOPMENT</li>
<?php if (aksesModul('printing.nota')): ?><li class="nav-item"><a class="nav-link" href="<?= site_url('printing/nota') ?>"><i class="nav-icon bi bi-receipt"></i><p>Nota Penjualan</p></a></li><?php endif ?>
<li class="nav-item"><a class="nav-link" href="<?= site_url('printing/konsumen') ?>"><i class="nav-icon bi bi-people"></i><p>Konsumen &amp; Tipe</p></a></li>
<li class="nav-item"><a class="nav-link" href="<?= site_url('printing/bahan-jenis') ?>"><i class="nav-icon bi bi-layers"></i><p>Jenis Bahan &amp; Tipe Mesin</p></a></li>
<li class="nav-item"><a class="nav-link" href="<?= site_url('printing/produk') ?>"><i class="nav-icon bi bi-box"></i><p>Produk &amp; Finishing</p></a></li>
<?php if ((new \App\Libraries\PrintingAccess())->allows('printing.h20', auth()->user())): ?>
<li class="nav-item"><a class="nav-link" href="<?= site_url('printing/harga') ?>"><i class="nav-icon bi bi-tags"></i><p>Harga Tipe &amp; Khusus</p></a></li>
<?php endif ?>
<?php endif ?>
