# Naskah Demonstrasi Akhir REPARA (Fitur #170)

Durasi total: ~10 menit (Anggota A: Keamanan & Database; Anggota B: Produk, Transaksi, AI, & API).

1. **Login & Keamanan (Anggota A, 1.5 menit):** Tunjukkan beranda `/`, masuk dengan akun Budi, lalu perlihatkan penguncian setelah 5 percobaan salah dan `login_histories`.
2. **Konsultasi AI & Masking (Anggota B, 1.5 menit):** Buka widget AI melayang, kirim gejala berisi nomor HP, tunjukkan bahwa `ai_call_logs` menyimpan versi tersamarkan dan menolak akses nomor pesanan orang lain.
3. **Ajukan Servis & Estimasi Bertingkat (Anggota B, 2 menit):** Jalankan `sp_ajukan_servis` (idempoten), lalu `sp_buat_estimasi` > Rp1.000.000 sehingga status masuk `menunggu_approval_pemilik` dan ditolak jika pembuat mencoba menyetujui sendiri.
4. **Konkurensi & Webhook Pembayaran (Anggota A & B, 2 menit):** Simulasikan perebutan stok terakhir (`SELECT ... FOR UPDATE`), lalu kirim webhook gagal DP (`sp_catat_pembayaran`) untuk membuktikan stok ditahan dilepas otomatis.
5. **Audit Rantai Hash & Pemulihan (Anggota A, 3 menit):** Jalankan `GET /admin/audit-logs/verify-chain`, ubah satu baris `audit_logs` di DB untuk menunjukkan deteksi kegagalan rantai, lalu perlihatkan backup `mysqldump` ke `repara_restore`.
