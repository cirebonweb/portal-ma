<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

$crb = service('cirebonweb');

$routes->get('/', 'Home::index', ['filter' => 'crbAkses:home.dashboard']);

/**
 * Setiap grup route CORE memakai key modul yang sama dengan CrbAkses::$modules
 * dan key menu CORE terkait. Atur group pada app/Config/CrbAkses.php. Daftar
 * group kosong berarti modul publik.
 *
 * OVERRIDE HALAMAN CORE
 * ---------------------
 * Route CORE didaftarkan dengan namespace eksplisit Cirebonweb\Controllers.
 * Untuk memakai controller APP (mis. App\Controllers\Profil yang extends
 * Cirebonweb\Controllers\Profil), ganti namespace grupnya:
 *
 *   $crb->profil()->routes($routes, [
 *       'namespace' => 'App\\Controllers',
 *       'filter'    => 'crbAkses:profil',
 *   ]);
 */
$crb->profil()->routes($routes, ['filter' => 'crbAkses:profil']);
$crb->userList()->routes($routes, ['namespace' => 'App\\Controllers', 'filter' => 'crbAkses:vendor.user-list']);
$crb->userLogin()->routes($routes, ['filter' => 'crbAkses:vendor.user-login']);
$crb->statistik()->routes($routes, ['filter' => 'crbAkses:vendor.statistik']);
$crb->settingUmum()->routes($routes, ['filter' => 'crbAkses:vendor.setting-umum']);
$crb->settingCache()->routes($routes, ['filter' => 'crbAkses:vendor.setting-cache']);
$crb->settingOptimasi()->routes($routes, ['filter' => 'crbAkses:vendor.setting-optimasi']);
$crb->log()->routes($routes, ['filter' => 'crbAkses:vendor.log-email']);
$crb->dropdown()->routes($routes, ['filter' => 'crbAkses:dropdown']);

// Auth: login & magic link ditangani core, sisanya Shield.
service('auth')->routes($routes, ['except' => ['magic-link', 'register']]);
$crb->auth()->routes($routes);

// Gate sementara 9C tidak memberikan izin H dan selalu menolak production.
$routes->group('printing', ['namespace' => 'App\\Controllers\\Printing', 'filter' => ['session', 'printingDevelopment']], static function ($routes) {
    $routes->group('penawaran', ['filter' => 'crbAkses:printing.penawaran'], static function ($routes) {
        $routes->get('', 'Penawaran::index');
        $routes->get('detail/(:num)', 'Penawaran::detail/$1');
        foreach (['baru' => '', 'revisi/(:num)' => '/$1'] as $path => $args) {
            $h01 = ['filter' => 'printingAction:printing.h01'];
            $routes->get($path, 'Penawaran::form' . $args, $h01);
            $routes->post($path . '/kalkulasi', 'Penawaran::preview' . $args, $h01);
            $routes->post($path . '/simpan', 'Penawaran::save' . $args, $h01);
        }
        foreach (['setujui', 'tolak', 'konversi'] as $action) {
            $routes->post('detail/(:num)/' . $action, 'Penawaran::' . $action . '/$1', ['filter' => 'printingAction:printing.h02']);
        }
        $routes->post('detail/(:num)/validasi-diskon', 'Penawaran::validasiDiskon/$1', ['filter' => 'printingAction:printing.h07']);
    });
    $routes->group('nota', ['filter' => 'crbAkses:printing.nota'], static function ($routes) {
        $routes->get('', 'Nota::index');
        $routes->get('baru', 'Nota::baru', ['filter' => 'printingAction:printing.h03']);
        $routes->post('kalkulasi', 'Nota::kalkulasi', ['filter' => 'printingAction:printing.h03']);
        $routes->post('simpan', 'Nota::simpan', ['filter' => 'printingAction:printing.h03']);
        $routes->post('tabel', 'Nota::tabel');
        $routes->get('detail/(:num)', 'Nota::detail/$1');
        $routes->get('cetak/(:num)', 'Nota::cetak/$1');
        $routes->get('ubah/(:num)', 'NotaPerubahan::form/$1', ['filter' => 'printingAction:printing.h04']);
        $routes->post('ubah/(:num)/preview', 'NotaPerubahan::preview/$1', ['filter' => 'printingAction:printing.h04']);
        $routes->post('ubah/(:num)', 'NotaPerubahan::save/$1', ['filter' => 'printingAction:printing.h04']);
        $routes->get('batal/(:num)', 'NotaPerubahan::cancelForm/$1', ['filter' => 'printingAction:printing.h05']);
        $routes->post('batal/(:num)', 'NotaPerubahan::cancel/$1', ['filter' => 'printingAction:printing.h05']);
    });
    $routes->group('pengambilan', ['filter' => 'crbAkses:printing.pengambilan'], static function ($routes) {
        $routes->get('', 'Pengambilan::index');
        $routes->get('nota/(:num)', 'Pengambilan::detail/$1');
        $routes->post('nota/(:num)', 'Pengambilan::manual/$1', ['filter' => 'printingAction:printing.h13']);
        $routes->post('nota/(:num)/koreksi/(:num)', 'Pengambilan::correct/$1/$2', ['filter' => 'printingAction:printing.h14']);
        $routes->post('nota/(:num)/produksi/(:num)', 'Pengambilan::production/$1/$2', ['filter' => 'printingAction:printing.h12']);
    });
    $routes->group('pembayaran', ['filter' => 'crbAkses:printing.pembayaran'], static function ($routes) {
        $routes->get('', 'Pembayaran::index');
        $routes->post('tabel', 'Pembayaran::tabel');
        $routes->get('bukti/(:num)', 'Pembayaran::bukti/$1');
        $routes->get('cari', 'Pembayaran::lookup', ['filter' => 'printingAction:printing.h08']);
        $routes->get('nota/(:num)', 'Pembayaran::form/$1', ['filter' => 'printingAction:printing.h08']);
        $routes->post('simpan', 'Pembayaran::simpan', ['filter' => 'printingAction:printing.h08']);
        $routes->get('koreksi/(:num)', 'Pembayaran::koreksi/$1', ['filter' => 'printingAction:printing.h09']);
        $routes->post('koreksi/(:num)', 'Pembayaran::simpanKoreksi/$1', ['filter' => 'printingAction:printing.h09']);
        $routes->get('bukti-arsip/(:num)', 'Pembayaran::buktiArsip/$1', ['filter' => 'printingAction:printing.h09']);
        $routes->get('refund', 'Refund::lookup');
        $routes->get('refund/(:num)', 'Refund::form/$1');
        $routes->post('refund/(:num)', 'Refund::save/$1');
    });
    $routes->group('laporan', ['filter' => 'crbAkses:printing.laporan'], static function ($routes) {
        $routes->get('', 'Laporan::index');
        $routes->post('tabel', 'Laporan::tabel');
        $routes->get('detail/(:num)', 'Laporan::detail/$1');
        $routes->get('cetak/(:num)', 'Laporan::cetak/$1');
        foreach (\App\Libraries\PrintingReportService::PERMISSIONS as $action => $permission) {
            $routes->post($action . '/(:num)', 'Laporan::mutasi/$1/' . $action, ['filter' => 'printingAction:printing.' . $permission]);
        }
    });
    $routes->get('log-laporan', 'Laporan::riwayat', ['filter' => 'crbAkses:printing.laporan']);
    $routes->get('statistik', 'Statistik::index', ['filter' => 'crbAkses:printing.statistik']);
    $routes->get('konsumen', 'Konsumen::index');
    $routes->get('bahan-jenis', 'BahanJenis::index');
    $routes->get('produk', 'Produk::index');
    foreach (['produk' => 'Produk', 'finishing' => 'Finishing'] as $path => $controller) {
        $routes->post($path . '/tabel', $controller . '::tabel');
        $routes->post($path . '/get-id', $controller . '::getId');
        $routes->post($path . '/simpan', $controller . '::simpan', ['filter' => 'printingAction:printing.h20']);
        $routes->post($path . '/hapus', $controller . '::hapus', ['filter' => 'printingAction:printing.h20']);
        $routes->get($path . '/dropdown', $controller . '::dropdown');
    }
    $routes->post('produk/hpp', 'Produk::hpp', ['filter' => 'printingAction:printing.h19']);
    $routes->get('harga', 'HargaTipe::index', ['filter' => 'printingAction:printing.h20']);
    foreach (['harga-tipe' => 'HargaTipe', 'harga-khusus' => 'HargaKhusus'] as $path => $controller) {
        foreach (['tabel', 'get-id' => 'getId', 'simpan', 'hapus'] as $key => $method) {
            $routes->post($path . '/' . (is_string($key) ? $key : $method), $controller . '::' . $method, ['filter' => 'printingAction:printing.h20']);
        }
    }
    foreach (['konsumen' => 'Konsumen', 'konsumen-tipe' => 'KonsumenTipe', 'mesin-tipe' => 'MesinTipe', 'bahan-jenis' => 'BahanJenis'] as $path => $controller) {
        foreach (['tabel', 'get-id' => 'getId', 'simpan', 'hapus'] as $key => $method) {
            $routes->post($path . '/' . (is_string($key) ? $key : $method), $controller . '::' . $method);
        }
        $routes->get($path . '/dropdown', $controller . '::dropdown');
    }
});
