# Panduan Pengguna REPARA per Peran (Fitur #168)

## 1. Pelanggan
1. **Daftar & Verifikasi:** Buat akun di `/register`, klik tautan verifikasi email, lalu masuk di `/login` (atau gunakan **Masuk dengan Google**).
2. **Konsultasi AI:** Buka dashboard pelanggan (`/demo/pelanggan`) dan klik ikon asisten AI melayang untuk menanyakan gejala perangkat (*saran awal, bukan diagnosis final*).
3. **Ajukan & Pantau Servis:** Pilih mitra terverifikasi, ajukan keluhan, setujui estimasi biaya, bayar DP simulasi, dan cetak bukti servis (`/service-requests/{id}/print`).

## 2. Mitra Teknisi
1. Menerima pesanan yang ditugaskan, mencatat pemeriksaan, dan memanggil `sp_buat_estimasi` dengan rincian jasa serta suku cadang.
2. Estimasi di atas Rp1.000.000 otomatis berstatus `menunggu_approval_pemilik`.

## 3. Mitra Pemilik
1. Meninjau dan menyetujui estimasi bernilai besar (tidak dapat menyetujui estimasi yang dibuatnya sendiri).
2. Mengelola stok suku cadang, mengimpor CSV katalog, memantau laporan pendapatan, dan menutup periode akuntansi.

## 4. Admin Platform
1. Mengelola data induk (`/admin/brands`), menonaktifkan/mengaktifkan akun dengan alasan, dan meninjau permintaan perubahan hak akses dua admin.
2. Memantau status sistem (`/admin/system-status`), laporan audit, dan verifikasi keutuhan rantai hash (`/admin/audit-logs/verify-chain`).
