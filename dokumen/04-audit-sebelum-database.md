# Audit Sebelum Rancangan Database

**Status 30 November 2026: audit bisnis A–H selesai.** Seluruh jawaban aktif dikonsolidasikan di [05-keputusan-terkonfirmasi.md](./05-keputusan-terkonfirmasi.md). Pertanyaan historis tersedia melalui riwayat Git dokumen ini, bukan daftar pekerjaan aktif.

## Gerbang teknis berikutnya
- Bandingkan kebutuhan A–H terhadap migration, FK/index, trigger, model/controller dan CORE yang aktual; catat gap dan usulan tanpa mengasumsikan skema telah sesuai.
- Uji kompatibilitas Excel VBA + MDE (lihat 06); pertahankan nomor, nominal dan data historis; data 2026 untuk tes, impor 2023+ dan delta cutover.
- Kunci rancangan fisik setelah verifikasi: alokasi diskon/pembulatan, snapshot HPP, refund minimal, pengambilan manual/SPB, status produksi minimum, laporan shift, referensi pembayaran dan pemetaan hak akses.
- Uji nota/DP/lunas, bukti wajib, kembalian, harga=HPP, diskon 100%, konversi, edit/refund, batal, pengambilan campuran, backdate/shift, laporan terkunci, selisih dan migrasi.
- Prioritas master → nota → pembayaran → laporan → pengambilan/SPB → Penawaran → migrasi dan cutover. Produksi/stok penuh dan modul Admin Keuangan lanjutan; HPP aktual produksi dan biaya Mitra rinci tidak memblokir nota.

Audit teknis belum selesai. Jangan membuka audit bisnis baru kecuali terdapat konflik nyata; tidak mengubah kode atau migration sebelum hasil teknis disetujui.
