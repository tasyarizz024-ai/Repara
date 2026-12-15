# REPARA — Ide Proyek

**Tagline:** Tahu dulu kerusakannya, baru pilih tempat servis yang tepat.

## 1. Masalah yang diselesaikan
1. Pelanggan sering tidak tahu apakah kerusakan perangkatnya ringan atau berat, sehingga takut ditipu atau dimintai biaya berlebihan.
2. Harga dan kualitas tempat servis sulit dibandingkan; informasinya tersebar di chat dan brosur.
3. Setelah menyerahkan perangkat, pelanggan tidak tahu perkembangan perbaikannya.
4. Tempat servis kecil mencatat pesanan, suku cadang, dan garansi di buku atau Excel sehingga stok sering selisih dan garansi sulit dilacak.

## 2. Solusi
REPARA menyatukan empat hal dalam satu web:
- **Konsultasi AI** yang memberi perkiraan penyebab dan langkah periksa awal (bukan diagnosis final).
- **Pencarian dan perbandingan mitra servis** menurut jenis kerusakan, harga, lokasi, dan rating.
- **Alur pesanan yang transparan:** permintaan, pemeriksaan, estimasi biaya, persetujuan pelanggan, pengerjaan, pembayaran, garansi.
- **Alat kerja mitra:** pesanan, teknisi, stok suku cadang, transaksi, dan laporan.

Yang membedakan dari sekadar aplikasi pemesanan: seluruh aturan penting (stok, status, persetujuan, audit) dijaga **oleh database**, sehingga datanya tetap benar walau aplikasinya salah atau diserang.

## 3. Persona
| Persona | Kebutuhan | Cerita singkat |
|---|---|---|
| **Budi, 21, mahasiswa** (Pelanggan) | Laptop mati total, takut biaya mahal | Bertanya ke AI, melihat tiga mitra, membandingkan estimasi, menyetujui yang paling masuk akal. |
| **Bu Sari, pemilik "Sari Service"** (Mitra Pemilik) | Stok dan keuangan rapi, estimasi mahal harus lewat dia | Menyetujui estimasi besar, melihat laporan pendapatan, menerima ringkasan mingguan lewat email. |
| **Dani, teknisi** (Mitra Teknisi) | Tahu tugasnya, mencatat diagnosis cepat | Menerima pesanan, menulis diagnosis, mengusulkan estimasi, memakai suku cadang. |
| **Rina, admin platform** (Admin) | Menjaga kualitas dan keamanan | Memverifikasi mitra baru, memantau log mencurigakan, mengevaluasi jawaban AI. |

## 4. Skenario demo utama (fitur #170)
Satu cerita berurutan, dilatih sebelum hari demo, mencakup keberhasilan, kegagalan yang disengaja, dan pemulihan:

1. **Login dan keamanan.** Budi masuk dengan Google, lalu dikunci setelah lima percobaan salah pada akun lain untuk memperlihatkan penguncian.
2. **Konsultasi AI.** Budi menulis "laptop mati, lampu charger menyala". AI menjawab dengan kemungkinan penyebab. Data Budi disamarkan sebelum dikirim, dan pemanggilan tercatat di `ai_call_logs`.
3. **Pilih mitra.** Tiga mitra muncul, diurutkan menurut kecocokan dan rating.
4. **Ajukan servis** dengan foto kerusakan. Klik ganda pada tombol kirim tidak membuat pesanan ganda (idempotensi).
5. **Diagnosis dan estimasi.** Dani mencatat diagnosis dan estimasi Rp1.350.000. Karena melewati ambang, estimasi **menunggu persetujuan Bu Sari**; Dani tidak bisa menyetujuinya sendiri.
6. **Persetujuan pelanggan.** Budi menyetujui. `sp_setujui_estimasi` mengurangi stok, menahan suku cadang, mengubah status, dan menulis audit dalam satu transaksi.
7. **Kegagalan disengaja #1: konkurensi.** Dua sesi serentak berebut suku cadang terakhir; satu berhasil, satu ditolak dengan pesan jelas.
8. **Kegagalan disengaja #2: pembayaran.** Webhook simulasi mengirim status gagal; stok yang ditahan dilepas otomatis.
9. **Pembayaran berhasil,** perangkat diserahkan, garansi terbit, Budi memberi ulasan.
10. **Audit.** Admin menelusuri seluruh riwayat satu pesanan; verifikasi rantai hash membuktikan log utuh.
11. **Pemulihan.** Satu tabel sengaja dihapus; basis data dikembalikan ke menit sebelum kesalahan memakai backup dan binlog.

## 5. Fitur unggulan (kontrak butuh satu)
**#119 Asisten AI dengan konteks data pengguna.** Asisten menjawab berdasarkan perangkat dan riwayat servis milik pelanggan itu sendiri (bukan data orang lain), menyamarkan identitas sebelum dikirim ke LLM, dibatasi kuota, dan setiap jawabannya dicatat dan dievaluasi. Dipilih karena menyambungkan hampir semua tab: login, hak akses, audit, keamanan, dan logika database.

Cadangan bila terlalu berat: **#40** transaksi atomik pada persetujuan estimasi.

## 6. Data contoh untuk seeder
- 3 organisasi mitra (Sari Service, Lampung Gadget Care, Mitra Printer 24), 6 teknisi, 20 pelanggan, 3 admin.
- 4 kategori perangkat bertingkat (HP, Laptop, PC, Printer) dengan 30 jenis kerusakan, 12 merek, 60 model.
- 120 suku cadang dengan stok dan harga.
- 50.000 pesanan sintetis (seeder terpisah, hanya untuk uji kinerja).
- 40 pasang pertanyaan dan jawaban acuan untuk evaluasi AI.

## 7. Yang sengaja tidak dibangun
Kurir dan pelacakan perangkat, payment gateway sungguhan, aplikasi seluler, chat langsung antarpengguna, dan fitur yang tidak ada di backlog (lihat 19 fitur yang dilewati).
