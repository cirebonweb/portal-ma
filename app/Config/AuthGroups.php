<?php

declare(strict_types=1);

/**
 * This file is part of CodeIgniter Shield.
 *
 * (c) CodeIgniter Foundation <admin@codeigniter.com>
 *
 * For the full copyright and license information, please view
 * the LICENSE file that was distributed with this source code.
 */

namespace Config;

use CodeIgniter\Shield\Config\AuthGroups as ShieldAuthGroups;

class AuthGroups extends ShieldAuthGroups
{
    /**
     * --------------------------------------------------------------------
     * Default Group
     * --------------------------------------------------------------------
     * The group that a newly registered user is added to.
     */
    public string $defaultGroup = 'user';

    /** Pilihan assignment sementara; group transisi tetap terdaftar untuk akun lama. */
    public array $assignableGroups = [
        'superadmin', 'manajemen', 'supervisor_advertising', 'supervisor', 'cs',
        'admin_printing', 'admin_advertising', 'admin', 'user', 'developer',
    ];

    /**
     * --------------------------------------------------------------------
     * Groups
     * --------------------------------------------------------------------
     * An associative array of the available groups in the system, where the keys
     * are the group names and the values are arrays of the group info.
     *
     * Whatever value you assign as the key will be used to refer to the group
     * when using functions such as:
     *      $user->addGroup('superadmin');
     *
     * @var array<string, array<string, string>>
     *
     * @see https://codeigniter4.github.io/shield/quick_start_guide/using_authorization/#change-available-groups for more info
     */
    public array $groups = [
        'cs' => ['title' => 'CS Printing', 'description' => 'Group sementara; policy H tetap bahan meeting.'],
        'supervisor' => ['title' => 'Supervisor Printing', 'description' => 'Group sementara; policy H tetap bahan meeting.'],
        'supervisor_advertising' => ['title' => 'Supervisor Advertising', 'description' => 'Belum diberi wewenang bisnis.'],
        'admin_printing' => ['title' => 'Admin Printing', 'description' => 'Bukan pemetaan otomatis Admin Keuangan.'],
        'admin_advertising' => ['title' => 'Admin Advertising', 'description' => 'Belum diberi wewenang bisnis.'],
        'desainer' => ['title' => 'Desainer', 'description' => 'Pembuatan nota; bukan otomatis kewenangan CS.'],
        'operator' => ['title' => 'Operator', 'description' => 'Operasional produksi dan pengambilan sesuai Audit H.'],
        'kepala_produksi' => ['title' => 'Kepala Produksi', 'description' => 'Validasi produksi dan pengambilan sesuai Audit H.'],
        'admin_keuangan' => ['title' => 'Admin Keuangan', 'description' => 'Kewenangan keuangan bisnis; bukan administrator sistem.'],
        'manajemen' => ['title' => 'HRD (Manajemen)', 'description' => 'Policy historis dipertahankan sebagai bahan meeting.'],
        'superadmin' => [
            'title'       => 'Owner',
            'description' => 'Complete control of the site.',
        ],
        'admin' => [
            'title'       => 'Admin Umum',
            'description' => 'Day to day administrators of the site.',
        ],
        'developer' => [
            'title'       => 'Programmer',
            'description' => 'Site programmers.',
        ],
        'user' => [
            'title'       => 'Karyawan',
            'description' => 'General users of the site. Often customers.',
        ],
        'beta' => [
            'title'       => 'Beta User',
            'description' => 'Has access to beta-level features.',
        ],
    ];

    /**
     * --------------------------------------------------------------------
     * Permissions
     * --------------------------------------------------------------------
     * The available permissions in the system.
     *
     * If a permission is not listed here it cannot be used.
     */
    public array $permissions = [
        'printing.h01' => 'H01 Membuat Penawaran',
        'printing.h02' => 'H02 Validasi konversi Penawaran',
        'printing.h03' => 'H03 Membuat nota',
        'printing.h04' => 'H04 Mengubah nota',
        'printing.h05' => 'H05 Membatalkan nota',
        'printing.h06' => 'H06 Promo dan diskon normal',
        'printing.h07' => 'H07 Validasi diskon khusus/100%',
        'printing.h08' => 'H08 Menerima pembayaran',
        'printing.h09' => 'H09 Koreksi/hapus pembayaran salah',
        'printing.h10' => 'H10 Refund sebelum setor',
        'printing.h11' => 'H11 Refund setelah setor',
        'printing.h12' => 'H12 Validasi perubahan produksi',
        'printing.h13' => 'H13 Pengambilan/SPB',
        'printing.h14' => 'H14 Koreksi pengambilan',
        'printing.h15' => 'H15 Menyerahkan laporan',
        'printing.h16' => 'H16 Menerima/mengunci laporan',
        'printing.h17' => 'H17 Mengetahui laporan',
        'printing.h18' => 'H18 Membuka laporan terkunci',
        'printing.h19' => 'H19 Melihat HPP/margin',
        'printing.h20' => 'H20 Master harga/batas diskon',
        'admin.access'        => 'Can access the sites admin area',
        'admin.settings'      => 'Can access the main site settings',
        'users.manage-admins' => 'Can manage other admins',
        'users.create'        => 'Can create new non-admin users',
        'users.edit'          => 'Can edit existing non-admin users',
        'users.delete'        => 'Can delete existing non-admin users',
        'beta.access'         => 'Can access beta-level features',
    ];

    /**
     * --------------------------------------------------------------------
     * Permissions Matrix
     * --------------------------------------------------------------------
     * Maps permissions to groups.
     *
     * This defines group-level permissions.
     */
    public array $matrix = [
        'supervisor_advertising' => [],
        'admin_printing' => [],
        'admin_advertising' => [],
        'cs' => ['printing.h03', 'printing.h04', 'printing.h05', 'printing.h06', 'printing.h08', 'printing.h09', 'printing.h10', 'printing.h12', 'printing.h13', 'printing.h14', 'printing.h15', 'printing.h19'],
        'supervisor' => ['printing.h02', 'printing.h03', 'printing.h04', 'printing.h05', 'printing.h06', 'printing.h07', 'printing.h12', 'printing.h13', 'printing.h14', 'printing.h15', 'printing.h17', 'printing.h19', 'printing.h20'],
        'desainer' => ['printing.h03'],
        'operator' => ['printing.h13'],
        'kepala_produksi' => ['printing.h12', 'printing.h13', 'printing.h14'],
        'admin_keuangan' => ['printing.h01', 'printing.h02', 'printing.h03', 'printing.h04', 'printing.h06', 'printing.h09', 'printing.h10', 'printing.h11', 'printing.h16', 'printing.h18', 'printing.h19'],
        'manajemen' => ['printing.h01', 'printing.h02', 'printing.h06', 'printing.h07', 'printing.h08', 'printing.h11', 'printing.h16', 'printing.h17', 'printing.h18', 'printing.h19', 'printing.h20'],
        'superadmin' => [
            'admin.*',
            'users.*',
            'beta.*',
        ],
        'admin' => [
            'admin.access',
            'users.create',
            'users.edit',
            'users.delete',
            'beta.access',
        ],
        'developer' => [
            'admin.access',
            'admin.settings',
            'users.create',
            'users.edit',
            'beta.access',
        ],
        'user' => [],
        'beta' => [
            'beta.access',
        ],
    ];
}
