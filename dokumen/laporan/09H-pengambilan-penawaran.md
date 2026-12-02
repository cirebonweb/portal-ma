# 9H — Pengambilan dan Penawaran

**Status:** audit teknis diterima 2 Desember 2026 (WIB). Implementasi bertahap, dimulai dari H12 dan H13 manual. Tidak memulai 9I.

## Rancangan skema paket lanjutan

- SPB: `UNIQUE(no_spb)` setelah preflight data non-NULL dan allocator `spb` pada `dp_nomor_urut`. Nomor manual tetap NULL.
- H14: `dp_pengambilan_log` sebagai audit perubahan (ID transaksi, petugas, waktu, alasan, snapshot sebelum/sesudah); penanda batal nullable di header agar transaksi asli dapat tetap ditampilkan tetapi tidak masuk saldo. Tidak menulis qty negatif. Agregat, antrean, dan riwayat harus memakai aturan pembatalan yang sama.
- Penawaran: FK nullable dan unik dari Penawaran baru ke Penawaran yang digantikan. Ini mempertahankan histori dan mencegah dua pengganti langsung; validasi konversi dan penggantian harus mengunci baris lama yang sama. Tidak menambah snapshot HPP Penawaran.