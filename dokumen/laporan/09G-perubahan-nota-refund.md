# 9G — Perubahan Nota, Koreksi Pembayaran dan Refund

**Status:** ditutup secara teknis pada 2 Desember 2026 (WIB) setelah evaluasi GPT Chat pada `554407f35132c8b6256102c92caa4c884ccf136d`. Inti `f32bc93` diterima teknis pada `611a619`; migration `7a9d06f` dan penyempurnaan `335052e`. Penerapan development dicatat terpisah pada laporan 9H; persetujuan ini bukan izin deployment produksi. Penutupan 9F (`99a93cf`) sudah diterima.

| Jalur | Implementasi |
|---|---|
| H04/H12 | Preview tersimpan di sesi, hitung ulang di bawah lock nota. Nomor dan item lama tidak diterbitkan ulang. Basis lama menggunakan snapshot, tidak menebak tarif promo, dan tidak mengisi HPP historis `NULL`. H07 diperiksa ulang pada perubahan finansial yang memerlukannya. H12 melepas hanya pasangan layout/item terdampak bila aman, tanpa menghapus layout atau membalik stok. |
| H05 | Wajib alasan; validasi pembayaran aktual, refund, produksi dan pengambilan sebelum menghapus rincian serta menandai header batal. Status otomatis Jasa bukan bukti produksi/pengambilan. |
| H09 | Lock nota → laporan → pembayaran/rincian; laporan tidak dibuka otomatis. Hapus rincian dahulu sesuai FK, lalu pembayaran. Arsip snapshot dan alasan pada `dp_laporan_log` di transaksi yang sama. Alokasi urutan membaca maksimum aktif dan maksimum yang diarsipkan; tidak ada penomoran ulang. Bukti lama tetap privat. Hapus diblokir setelah refund; perubahan metode tanpa perubahan nominal tetap diperiksa. |
| H10/H11 bersama edit | Hanya refund aktual dalam batas kelebihan bayar hasil edit. H10 memilih satu laporan terkait yang terbuka pada hari itu dan belum pernah diterima. Jika ada penerimaan pernah disetor atau dari hari sebelumnya, seluruh refund masuk H11 dengan `laporan_id = NULL`; laporan lama tidak diubah. Trigger tetap menghitung saldo dan agregat. |

## Dasar refund persisten

Edit membuat dasar hanya sebesar tambahan kelebihan dan tidak mencatat refund rencana. Refund langsung maupun terpisah memakai layanan H10/H11 yang sama dan mengacu pada dasar melalui FK komposit 1:N. H11 dapat dicatat dari modul Pembayaran oleh Manajemen tanpa H04 atau perubahan matriks izin, juga ketika nota sudah Lunas. Di bawah lock nota, batas adalah nilai terendah antara sisa dasar dan kelebihan aktual. Dasar habis tidak dapat digunakan lagi; koreksi hapus yang berisiko membatalkan dasar ditahan. Refund lama tetap `dasar_id = NULL`, tanpa backfill. Detail skema dan kebijakan ada pada dokumen 03 dan 05.

## Verifikasi dan gerbang

- `portal_ma_test`: 34 tes PHPUnit / 2.091 assertion, 21 integrasi nota, 56 integrasi pembayaran/perubahan/refund, 18 integrasi laporan, 11 pemeriksaan migration, dan 691 pemeriksaan HTTP termasuk Edge (form H11 dengan akun Manajemen).
- DDL diuji setelah verifikasi `SELECT DATABASE()` pada koneksi aktual: upgrade dan rollback/reapply pada `portal_ma_test`; fresh dari kosong pada `portal_ma_test_fresh`. Rollback dengan histori ditolak. FK lintas nota ditolak dan 16 trigger lama tetap tersedia.
- Refund langsung atomik bersama edit, refund lintas hari dan bertahap, batas kelebihan aktual, saldo lama yang tidak diwariskan, FK, pengiriman ulang dan dua koneksi bersaing diuji.
- Cakupan baru mencakup HPP historis, preview wajib dan duplikasi dari halaman usang, H09 setelah refund, nomor urut terhapus, H10 lintas shift, riwayat H16 pada laporan terbuka, dan H11 tanpa perubahan laporan lama.
- 9I tetap memegang idempotensi lintas crash, rekonsiliasi bukti, backup, dan finalisasi hak akses sebelum deployment operasional.