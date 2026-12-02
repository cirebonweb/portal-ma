<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class CrbMenu extends BaseConfig
{
    /**
     * Menu tambahan milik APP.
     *
     * @var list<array<string, mixed>>
     */
    public array $menuApp = [
        [
            'key'   => 'home.dashboard',
            'label' => 'Dashboard',
            'url'   => '/',
            'icon'  => 'bi bi-speedometer2',
        ],
        [
            'key'   => 'profil',
            'label' => 'Profil',
            'url'   => 'profil',
            'icon'  => 'bi bi-person-circle',
        ],
    ];

    /**
     * Override tampilan menu bawaan CORE berdasarkan key.
     * Hanya label dan icon yang dapat diubah. Key dan URL tetap ditentukan
     * CORE; kebijakan akses diatur pada app/Config/CrbAkses.php.
     *
     * @var array<string, array{label?:string, icon?:string}>
     */
    public array $menuCore = [
        // 'vendor.user-list' => [
        //     'label'         => 'Manajemen Pengguna',
        //     'icon'          => 'bi bi-people',
        // ],
    ];

    /**
     * Rancangan 01: sengaja tidak masuk menuApp sampai route/CRUD dan izin lihat
     * tersedia. null berarti policy modul belum diputuskan, bukan akses publik.
     * Tidak dikirim ke helper URL/renderer CORE sehingga tidak ada broken link.
     */
    public array $menuBelumAktif = [
        'Umum' => [
            ['label' => 'Konsumen', 'url' => 'konsumen', 'module' => null],
            ['label' => 'Supplier', 'url' => 'supplier', 'module' => null],
            ['label' => 'Mitra', 'url' => 'mitra', 'module' => null],
            ['label' => 'Tipe Harga', 'url' => 'harga-tipe', 'module' => 'printing.harga'],
        ],
        'Digital Printing' => [
            ['label' => 'Penawaran', 'url' => 'printing/penawaran', 'module' => 'printing.penawaran'],
            ['label' => 'Nota Penjualan', 'url' => 'printing/nota', 'module' => 'printing.nota'],
            ['label' => 'Laporan Harian', 'url' => 'printing/laporan', 'module' => 'printing.laporan'],
            ['label' => 'Riwayat Pembayaran', 'url' => 'printing/pembayaran', 'module' => 'printing.pembayaran'],
            ['label' => 'Statistik Penjualan Harian', 'url' => 'printing/statistik', 'module' => 'printing.statistik'],
            ['label' => 'Riwayat Laporan', 'url' => 'printing/log-laporan', 'module' => 'printing.laporan'],
            ['label' => 'Data Cetak', 'url' => 'printing/cetak', 'module' => null],
            ['label' => 'Pengambilan Barang', 'url' => 'printing/pengambilan', 'module' => 'printing.pengambilan'],
            ['label' => 'Jenis Bahan', 'url' => 'printing/bahan-jenis', 'module' => null],
            ['label' => 'Bahan & Material', 'url' => 'printing/bahan', 'module' => null],
            ['label' => 'Order Bahan', 'url' => 'printing/bahan-order', 'module' => null],
            ['label' => 'Stok Bahan', 'url' => 'printing/bahan-stok', 'module' => null],
            ['label' => 'Stok Material', 'url' => 'printing/material-stok', 'module' => null],
            ['label' => 'Sisa Bahan', 'url' => 'printing/bahan-sisa', 'module' => null],
            ['label' => 'Limbah Bahan', 'url' => 'printing/bahan-limbah', 'module' => null],
            ['label' => 'Produk', 'url' => 'printing/produk', 'module' => 'printing.harga'],
            ['label' => 'Mesin/Peralatan', 'url' => 'printing/mesin', 'module' => null],
            ['label' => 'Finishing', 'url' => 'printing/finishing', 'module' => null],
            ['label' => 'Harga Khusus', 'url' => 'printing/harga-khusus', 'module' => 'printing.harga'],
        ],
        'Billboard' => [
            ['label' => 'Sewa Reklame', 'url' => 'billboard/sewa', 'module' => null],
            ['label' => 'Lokasi', 'url' => 'billboard/lokasi', 'module' => null],
            ['label' => 'Tagihan', 'url' => 'billboard/tagihan', 'module' => null],
        ],
        'Advertising' => [
            ['label' => 'Produk', 'url' => 'advertising/produk', 'module' => null],
            ['label' => 'Bahan', 'url' => 'advertising/bahan', 'module' => null],
            ['label' => 'Order', 'url' => 'advertising/order', 'module' => null],
        ],
        'Admin Keuangan' => [
            ['label' => 'Keuangan', 'url' => 'admin/keuangan', 'module' => null],
            ['label' => 'Laporan Keuangan', 'url' => 'admin/laporan-keuangan', 'module' => null],
        ],
    ];
}
