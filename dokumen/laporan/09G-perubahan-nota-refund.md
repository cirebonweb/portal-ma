# 9G — Perubahan Nota, Koreksi Pembayaran dan Refund

**Status:** jalur inti (`f32bc93`) diterapkan dan diuji pada 2 Desember 2026 (WIB). Belum ditutup: refund yang baru dicatat setelah transaksi edit selesai memerlukan keputusan teknis. Tidak ada migration, perubahan database operasional, atau pekerjaan 9H. Penutupan 9F dipisah (`99a93cf`).

| Jalur | Implementasi |
|---|---|
| H04/H12 | Preview tersimpan di sesi, hitung ulang di bawah lock nota. Nomor dan item lama tidak diterbitkan ulang. Basis lama menggunakan snapshot, tidak menebak tarif promo, dan tidak mengisi HPP historis `NULL`. H07 diperiksa ulang pada perubahan finansial yang memerlukannya. H12 melepas hanya pasangan layout/item terdampak bila aman, tanpa menghapus layout atau membalik stok. |
| H05 | Wajib alasan; validasi pembayaran aktual, refund, produksi dan pengambilan sebelum menghapus rincian serta menandai header batal. Status otomatis Jasa bukan bukti produksi/pengambilan. |
| H09 | Lock nota → laporan → pembayaran/rincian; laporan tidak dibuka otomatis. Hapus rincian dahulu sesuai FK, lalu pembayaran. Arsip snapshot dan alasan pada `dp_laporan_log` di transaksi yang sama. Alokasi urutan membaca maksimum aktif dan maksimum yang diarsipkan; tidak ada penomoran ulang. Bukti lama tetap privat. Hapus diblokir setelah refund; perubahan metode tanpa perubahan nominal tetap diperiksa. |
| H10/H11 bersama edit | Hanya refund aktual dalam batas kelebihan bayar hasil edit. H10 memilih satu laporan terkait yang terbuka pada hari itu dan belum pernah diterima. Jika ada penerimaan pernah disetor atau dari hari sebelumnya, seluruh refund masuk H11 dengan `laporan_id = NULL`; laporan lama tidak diubah. Trigger tetap menghitung saldo dan agregat. |

## Keputusan yang masih diperlukan

`kelebihan_bayar` adalah saldo turunan, bukan bukti penyebab. Setelah commit edit, skema aktif tidak menyimpan kaitan yang dapat membedakan kelebihan dari edit yang sah dengan saldo historis atau sebab lain. H11 tertunda — misalnya edit hari ini dan pengembalian uang besok — tidak ditawarkan berdasarkan saldo saja. Usulan: simpan dasar kelebihan bayar dari edit secara persisten pada nota, dengan nilai dan referensi yang bisa dilacak saat pencatatan refund terpisah. Alternatif: setujui secara eksplisit sumber rekonsiliasi yang dapat diaudit tanpa perubahan skema. Jangan membuat data refund rencana untuk tujuan ini.

## Verifikasi dan gerbang

- `portal_ma_test`: 34 tes PHPUnit / 2.091 assertion, 21 integrasi nota, 44 integrasi pembayaran/perubahan/refund, 18 integrasi laporan, 684 pemeriksaan HTTP termasuk Edge.
- Cakupan baru mencakup HPP historis, preview wajib dan duplikasi dari halaman usang, H09 setelah refund, nomor urut terhapus, H10 lintas shift, riwayat H16 pada laporan terbuka, dan H11 tanpa perubahan laporan lama.
- 9I tetap memegang idempotensi lintas crash, rekonsiliasi bukti, backup, dan finalisasi hak akses sebelum deployment operasional.