# BACKLOG REPARA — 151 fitur kontrak, urut per minggu

Sumber kebenaran pekerjaan. Dihasilkan dari katalog kontrak (`assets/catalog.js`) lalu diseimbangkan: setiap tab fitur terpenuhi minimal 85%, semua prasyarat ikut terpilih, beban minggu 10–15 berada di 25–75 poin, minggu 16 di bawah 30 poin, dan beban kedua anggota seimbang.

- **PJ A** = Anggota 1 (Ketua): keamanan, hak akses, audit, logika database, kinerja. **PJ B** = Anggota 2: data induk, transaksi, laporan, AI, API, pengalaman pengguna, operasional.
- Poin 3 = fitur kompleks; kolom "Rencana REPARA" memuat rencana singkat yang bisa disalin ke aplikasi perencana kontrak.
- Centang `[x]` bila **kode, uji, dan bukti** sudah ada (lihat Definition of Done di AGENTS.md).
- Fitur unggulan: **#119** Asisten tanya jawab AI dengan konteks data pengguna.

| Minggu | Poin | Jumlah fitur |
|---|---|---|
| 10 | 37 | 21 |
| 11 | 51 | 24 |
| 12 | 62 | 26 |
| 13 | 65 | 26 |
| 14 | 61 | 23 |
| 15 | 56 | 21 |
| 16 | 19 | 10 |
| **Total** | **351** | **151** |

## Minggu 10 — 37 poin

*Fondasi: skema database, auth dasar, peran, keamanan dasar, log pemanggilan AI.*

| Selesai | # | Poin | PJ | Tab | Fitur | Prasyarat | Rencana REPARA dan uji penerimaan |
|---|---|---|---|---|---|---|---|
| [ ] | 01 | 1 | A | Login dan Autentikasi | Tabel pengguna dan pendaftaran akun | — | **Uji:** Email yang sama tidak bisa didaftarkan dua kali. / Data pendaftaran tersimpan lengkap beserta waktu dibuat. |
| [ ] | 02 | 2 | A | Login dan Autentikasi | Kata sandi disimpan dalam bentuk acak satu arah (hash berbumbu) | 01 | **Uji:** Kolom kata sandi tidak memuat teks asli. / Dua pengguna dengan kata sandi sama memiliki hash berbeda. |
| [ ] | 03 | 1 | A | Login dan Autentikasi | Masuk dengan email atau nama pengguna | 01, 02 | **Uji:** Kata sandi benar berhasil dan kata sandi salah ditolak. / Pesan penolakan sama untuk email salah dan kata sandi salah. |
| [ ] | 04 | 2 | A | Login dan Autentikasi | Kebijakan kata sandi | 02 | **Uji:** Kata sandi pendek atau umum ditolak dengan alasan yang jelas. / Kebijakan tertulis dan sama pada pendaftaran serta penggantian. |
| [ ] | 13 | 2 | A | Pengguna, Peran, dan Hak Akses | Tabel peran dan izin | 01 | **Uji:** Peran dan izin dapat ditambah tanpa mengubah kode. / Setiap peran memiliki daftar izin yang jelas pada tabel. |
| [ ] | 14 | 2 | A | Pengguna, Peran, dan Hak Akses | Penetapan peran pada pengguna | 13 | **Uji:** Pengguna dengan dua peran memperoleh gabungan izin kedua peran. / Mencabut peran segera mencabut izinnya. |
| [ ] | 23 | 2 | B | Data Induk dan Skema | Rancangan skema relasional dan diagram relasi | — | **Uji:** Setiap tabel punya kunci utama. / Diagram relasi cocok dengan basis data yang dibuat. |
| [ ] | 24 | 1 | B | Data Induk dan Skema | Kamus data lengkap | 23 | **Uji:** Setiap tabel dan kolom tercantum. / Setiap kolom memiliki tipe, aturan kosong, dan contoh isi. |
| [ ] | 25 | 2 | B | Data Induk dan Skema | Skrip migrasi skema bernomor versi | 23 | **Uji:** Menjalankan semua berkas berurutan pada basis data kosong menghasilkan skema lengkap. / Setiap perubahan setelah versi 1 punya berkas versi sendiri. |
| [ ] | 26 | 2 | B | Data Induk dan Skema | Kunci asing dengan aturan hapus dan ubah beralasan | 23 | **Uji:** Data anak tanpa induk ditolak oleh basis data. / Setiap kunci asing memiliki aturan hapus dan ubah beralasan. |
| [ ] | 27 | 2 | B | Data Induk dan Skema | Aturan penjaga data (constraint) lanjutan: nilai unik, pemeriksaan nilai, nilai bawaan | 23 | **Uji:** Minimal tiga aturan penjaga (constraint) selain kunci diuji dengan data yang ditolak dan yang diterima. / Pelanggaran ditolak langsung oleh basis data. |
| [ ] | 28 | 3 | B | Data Induk dan Skema | Normalisasi sampai bentuk normal ketiga dengan alasan | 23 | **Rencana:** Normalisasi 3NF: pisahkan brands, device_models, problem_types; tulis alasan tiap pemisahan. **Uji:** Ada kondisi sebelum dan sesudah normalisasi yang terdokumentasi. / Pelanggaran bentuk normal yang disengaja memiliki alasan tertulis. |
| [ ] | 29 | 1 | B | Data Induk dan Skema | Tabel acuan (status, kategori, satuan) menggantikan teks bebas | 23 | **Uji:** Tidak ada kolom status atau kategori yang berisi teks bebas. / Menambah nilai baru cukup menambah satu baris acuan. |
| [ ] | 30 | 2 | B | Data Induk dan Skema | Pengelolaan data induk lengkap: daftar, cari, tambah, ubah, hapus | 23 | **Uji:** Data dapat ditambah, diubah, dan dihapus dari web dan tersimpan di basis data. / Daftar memiliki pencarian dan pembagian halaman, dan kesalahan pengguna ditampilkan jelas. |
| [ ] | 82 | 2 | A | Login dan Autentikasi | Tabel identitas eksternal untuk akun sosial | 01 | **Uji:** Satu pengguna dapat memiliki beberapa penyedia sekaligus. / Identitas eksternal yang sama tidak bisa ditautkan ke dua akun berbeda. |
| [ ] | 118 | 2 | B | Integrasi Kecerdasan Buatan | Pencatatan setiap pemanggilan kecerdasan buatan | 01 | **Uji:** Setiap pemanggilan menghasilkan satu baris lengkap, termasuk saat gagal. / Laporan biaya per pengguna per hari dapat dibuat dari tabel. |
| [ ] | 140 | 2 | A | Keamanan Aplikasi dan Data | Perlindungan pemalsuan permintaan lintas situs | 01 | **Uji:** Permintaan tanpa token yang benar ditolak. / Token berganti pada setiap sesi. |
| [ ] | 141 | 2 | A | Keamanan Aplikasi dan Data | Pencegahan penyisipan skrip pada tampilan | — | **Uji:** Masukan berisi skrip tampil sebagai teks biasa. / Kebijakan keamanan konten aktif dan dibuktikan. |
| [ ] | 142 | 2 | A | Keamanan Aplikasi dan Data | Kueri berparameter di seluruh aplikasi | — | **Uji:** Pemindaian kode tidak menemukan penyambungan masukan ke kueri. / Uji masukan berbahaya pada semua formulir gagal menembus. |
| [ ] | 145 | 1 | A | Keamanan Aplikasi dan Data | Header keamanan dan cookie aman | — | **Uji:** Cookie sesi tidak dapat dibaca skrip. / Pemeriksaan header menunjukkan semua pengaturan aktif. |
| [ ] | 146 | 1 | A | Keamanan Aplikasi dan Data | Pengelolaan rahasia di luar kode | — | **Uji:** Pencarian di repositori tidak menemukan rahasia. / Contoh berkas konfigurasi tanpa nilai rahasia tersedia. |

## Minggu 11 — 51 poin

*Alur inti: akun lengkap, CRUD data induk, permintaan servis, stok, log.*

| Selesai | # | Poin | PJ | Tab | Fitur | Prasyarat | Rencana REPARA dan uji penerimaan |
|---|---|---|---|---|---|---|---|
| [ ] | 05 | 3 | A | Login dan Autentikasi | Batas percobaan masuk gagal dan penguncian sementara | 03 | **Rencana:** Kunci akun 15 menit setelah 5 gagal; kolom failed_attempts dan locked_until pada users. **Uji:** Lima kali gagal berturut-turut mengunci akun selama waktu yang ditetapkan. / Akun terbuka otomatis setelah waktu habis dan penghitung kembali nol setelah berhasil masuk. |
| [ ] | 06 | 2 | A | Login dan Autentikasi | Riwayat masuk: waktu, alamat jaringan, perangkat, hasil | 03 | **Uji:** Setiap percobaan masuk menambah satu baris riwayat. / Pengguna dapat melihat riwayat masuk akunnya sendiri. |
| [ ] | 08 | 1 | A | Login dan Autentikasi | Penggantian kata sandi dengan konfirmasi sandi lama | 04 | **Uji:** Penggantian tanpa sandi lama yang benar ditolak. / Setelah penggantian, sandi lama tidak berlaku lagi. |
| [ ] | 11 | 2 | A | Login dan Autentikasi | Penonaktifan dan pengaktifan kembali akun dengan alasan tercatat | 01 | **Uji:** Akun nonaktif tidak dapat masuk. / Alasan, pelaku, dan waktu perubahan status tersimpan. |
| [ ] | 12 | 2 | A | Login dan Autentikasi | Perlindungan masuk dari penyisipan perintah SQL dengan bukti uji | 03 | **Uji:** Tidak ada perintah SQL pada proses masuk yang menyambung masukan pengguna. / Minimal lima masukan berbahaya diuji dan gagal menembus, dengan bukti terdokumentasi. |
| [ ] | 15 | 2 | A | Pengguna, Peran, dan Hak Akses | Pembatasan halaman dan tombol menurut izin | 14 | **Uji:** Pengguna tanpa izin tidak melihat menu terkait. / Dua peran berbeda melihat tampilan yang berbeda. |
| [ ] | 16 | 2 | A | Pengguna, Peran, dan Hak Akses | Pembatasan di sisi server untuk akses langsung ke alamat halaman | 15 | **Uji:** Akses langsung ke halaman terlarang menghasilkan penolakan. / Pemeriksaan izin dilakukan pada setiap permintaan, bukan hanya saat masuk. |
| [ ] | 31 | 2 | B | Data Induk dan Skema | Hapus lembut: data ditandai terhapus dan bisa dipulihkan | 30 | **Uji:** Data yang dihapus tidak tampil tetapi masih ada di basis data. / Data terhapus dapat dipulihkan oleh admin. |
| [ ] | 34 | 3 | B | Transaksi dan Proses Bisnis | Transaksi kepala dan rincian | 23 | **Rencana:** service_requests sebagai kepala, service_request_items sebagai rincian layanan dan suku cadang. **Uji:** Dokumen dengan beberapa rincian tersimpan lengkap dan dapat dibuka kembali. / Total dihitung dari rincian, dan dokumen tanpa rincian ditolak. |
| [ ] | 35 | 2 | B | Transaksi dan Proses Bisnis | Nomor dokumen otomatis tanpa bentrok | 34 | **Uji:** Nomor dibuat sistem dan tidak bisa diubah pengguna. / Dua dokumen yang dibuat hampir bersamaan tidak pernah bernomor sama. |
| [ ] | 36 | 2 | B | Transaksi dan Proses Bisnis | Stok atau saldo dengan mutasi tercatat | 34 | **Uji:** Stok atau saldo sama dengan penjumlahan seluruh mutasinya. / Setiap transaksi yang mengubah stok menambah baris mutasi. |
| [ ] | 54 | 2 | A | Audit, Log, dan Kepatuhan | Tabel audit perubahan dengan nilai lama dan baru | 01 | **Uji:** Baris audit memuat pengguna, waktu, tindakan, nilai lama, dan nilai baru. / Baris audit tidak bisa dihapus lewat aplikasi. |
| [ ] | 56 | 2 | A | Audit, Log, dan Kepatuhan | Log aktivitas pengguna: halaman, aksi, waktu | 01 | **Uji:** Aksi penting (masuk, ubah, setujui, ekspor) tercatat. / Log dapat dicari menurut pengguna dan rentang waktu. |
| [ ] | 57 | 2 | A | Audit, Log, dan Kepatuhan | Log kesalahan aplikasi dan basis data terstruktur | — | **Uji:** Kesalahan yang disengaja pada web tercatat dengan lokasi yang jelas. / Pengguna melihat pesan ramah, bukan rincian teknis. |
| [ ] | 70 | 2 | A | Logika di Dalam Basis Data | Function validasi data: nomor identitas dan format kode | — | **Uji:** Function menolak minimal lima contoh data tidak sah dan menerima lima contoh sah. / Function dipakai oleh constraint, trigger, atau prosedur. |
| [ ] | 83 | 3 | A | Login dan Autentikasi | Masuk dengan Google | 03, 82 | **Rencana:** Login Google lewat Laravel Socialite atau simulasi alur OAuth; pengguna baru otomatis Pelanggan. **Uji:** Masuk pertama membuat akun lokal dan identitas eksternal; masuk kedua memakai akun yang sama. / Pembatalan atau kegagalan di sisi penyedia ditangani dengan pesan jelas dan tidak membuat akun setengah jadi. |
| [ ] | 89 | 2 | A | Login dan Autentikasi | Verifikasi surel saat pendaftaran | 01 | **Uji:** Akun belum terverifikasi tidak dapat masuk. / Tautan verifikasi kedaluwarsa dapat dikirim ulang dengan batas frekuensi. |
| [ ] | 129 | 3 | B | Integrasi Layanan dan API | API REST untuk entitas utama | 30 | **Rencana:** REST API untuk perangkat dan permintaan servis dengan kode status benar dan paginasi. **Uji:** Setiap operasi mengembalikan kode status yang sesuai (200, 201, 400, 401, 403, 404). / Permintaan tanpa izin ditolak sebelum menyentuh basis data. |
| [ ] | 144 | 2 | A | Keamanan Aplikasi dan Data | Unggah berkas aman | 01 | **Uji:** Berkas berbahaya yang menyamar sebagai gambar ditolak. / Berkas tidak dapat dijalankan lewat alamat langsung. |
| [ ] | 151 | 2 | B | Pengalaman Pengguna dan Fitur Pendukung | Notifikasi di dalam aplikasi dengan status baca | 01 | **Uji:** Jumlah belum dibaca selalu benar. / Pengguna hanya melihat notifikasinya sendiri. |
| [ ] | 153 | 2 | B | Pengalaman Pengguna dan Fitur Pendukung | Pencarian teks penuh dengan peringkat | — | **Uji:** Hasil lebih relevan muncul lebih atas. / Pencarian lebih cepat daripada LIKE pada data besar (dibuktikan). |
| [ ] | 154 | 2 | B | Pengalaman Pengguna dan Fitur Pendukung | Penyaringan lanjutan dan halaman di sisi server | — | **Uji:** Memuat jutaan baris tidak memuat semuanya ke peramban. / Penyaring tidak membuka celah penyisipan perintah. |
| [ ] | 161 | 2 | B | Operasional dan Mutu Perangkat Lunak | Skrip pemasangan sekali jalan | 25 | **Uji:** Menjalankan skrip dua kali tidak merusak data. / Orang lain berhasil memasang dari nol mengikuti satu langkah. |
| [ ] | 162 | 2 | B | Operasional dan Mutu Perangkat Lunak | Lingkungan pengembangan, uji, dan produksi terpisah | — | **Uji:** Uji otomatis berjalan pada basis data uji, bukan produksi. / Perpindahan lingkungan hanya mengganti konfigurasi. |

## Minggu 12 — 62 poin

*Proses bisnis dan data: transaksi atomik, laporan dasar, procedure, data uji, kuota AI.*

| Selesai | # | Poin | PJ | Tab | Fitur | Prasyarat | Rencana REPARA dan uji penerimaan |
|---|---|---|---|---|---|---|---|
| [x] | 07 | 3 | A | Login dan Autentikasi | Lupa kata sandi dengan token sekali pakai berbatas waktu | 03 | **Rencana:** Token reset acak 64 karakter, disimpan sebagai hash, berlaku 30 menit dan sekali pakai. **Uji:** Token tidak dapat dipakai dua kali dan ditolak setelah kedaluwarsa. / Token tersimpan sebagai hash, bukan teks asli. |
| [x] | 09 | 3 | A | Login dan Autentikasi | Pengelolaan sesi: tabel sesi, kedaluwarsa, keluar dari semua perangkat | 03 | **Rencana:** Tabel sessions berisi expires_at; tombol keluar dari semua perangkat menghapus seluruh sesi pengguna. **Uji:** Sesi yang kedaluwarsa tidak bisa dipakai lagi. / Keluar dari semua perangkat mengakhiri seluruh sesi pengguna itu. |
| [x] | 17 | 3 | A | Pengguna, Peran, dan Hak Akses | Peran bertingkat dengan pewarisan hak | 13 | **Rencana:** Tabel roles punya parent_id; Mitra Pemilik mewarisi izin Mitra Teknisi lewat CTE rekursif. **Uji:** Peran induk memperoleh izin peran anak tanpa duplikasi data. / Perubahan izin pada peran anak ikut berlaku pada peran induk. |
| [x] | 18 | 3 | A | Pengguna, Peran, dan Hak Akses | Pembatasan data menurut kepemilikan atau unit kerja | 14 | **Rencana:** Query scope berdasarkan organization_id; teknisi hanya melihat pesanan yang ditugaskan kepadanya. **Uji:** Dua pengguna dengan data berbeda tidak dapat melihat data satu sama lain. / Atasan melihat data bawahannya saja. |
| [x] | 32 | 3 | B | Data Induk dan Skema | Riwayat versi data induk dengan nilai sebelumnya | 30 | **Rencana:** master_versions menyimpan nilai lama layanan dan harga; admin dapat mengembalikan harga lama. **Uji:** Setelah tiga kali perubahan, ketiga versi lama dapat dilihat. / Versi lama dapat dipulihkan menjadi data aktif. |
| [x] | 33 | 3 | B | Data Induk dan Skema | Impor data massal dengan validasi dan laporan kesalahan per baris | 30 | **Rencana:** Impor CSV katalog suku cadang; baris salah masuk import_errors dengan nomor baris dan alasan. **Uji:** Berkas berisi baris benar dan salah menghasilkan data masuk yang benar dan laporan kesalahan per baris. / Impor yang diulang tidak menggandakan data. |
| [x] | 40 | 3 | B | Transaksi dan Proses Bisnis | Proses atomik dengan pembatalan otomatis saat gagal | 34 | **Rencana:** sp_setujui_estimasi mengurangi stok, mengubah status, dan menulis riwayat dalam satu transaksi. **Uji:** Kegagalan sengaja pada langkah terakhir membatalkan seluruh langkah sebelumnya. / Bukti sebelum dan sesudah kegagalan terdokumentasi. |
| [x] | 45 | 2 | B | Laporan dan Analitik | Laporan gabungan beberapa tabel dengan penyaring tanggal | 34 | **Uji:** Laporan memuat data dari minimal tiga tabel. / Mengubah rentang tanggal mengubah isi dengan benar dan cocok dengan hitungan manual. |
| [x] | 46 | 2 | B | Laporan dan Analitik | Rekap dan peringkat dengan pengelompokan | 34 | **Uji:** Rekap menampilkan total dan jumlah per kelompok. / Peringkat urut benar dan cocok dengan hitungan manual. |
| [x] | 47 | 2 | B | Laporan dan Analitik | Dashboard ringkasan dari view | 46 | **Uji:** Minimal dua view dipakai oleh dashboard. / Angka dashboard berubah ketika data berubah. |
| [x] | 55 | 3 | A | Audit, Log, dan Kepatuhan | Trigger audit otomatis pada tabel penting | 54 | **Rencana:** Trigger AFTER UPDATE dan DELETE pada service_requests, payments, spare_parts, users menulis audit_logs. **Uji:** Setiap tambah, ubah, dan hapus pada tabel penting menambah baris audit. / Perubahan yang dikirim langsung lewat alat basis data tetap tercatat. |
| [x] | 63 | 2 | A | Logika di Dalam Basis Data | Fungsi tersimpan di basis data (stored function) untuk perhitungan aturan bisnis | 34 | **Uji:** Function memberi hasil benar untuk minimal lima nilai uji. / Function dipakai oleh minimal satu laporan atau proses. |
| [x] | 72 | 2 | A | Kinerja, Pemulihan, dan Mutu | Pembangkit data uji puluhan ribu baris | 23 | **Uji:** Minimal satu tabel berisi 50 ribu baris atau lebih. / Data uji tidak melanggar constraint dan wajar. |
| [x] | 85 | 2 | A | Login dan Autentikasi | Penautan dan pelepasan akun sosial di profil | 82 | **Uji:** Pelepasan akun sosial terakhir tanpa kata sandi ditolak dengan penjelasan. / Penautan dan pelepasan tercatat pada riwayat. |
| [x] | 94 | 3 | B | Data Induk dan Skema | Data bertingkat dengan kueri rekursif | 23 | **Rencana:** Kategori perangkat dan kerusakan bertingkat; CTE rekursif menampilkan pohon beserta turunannya. **Uji:** Satu kueri menampilkan seluruh turunan sebuah simpul sampai kedalaman bebas. / Siklus (A menjadi induk B dan B induk A) ditolak. |
| [x] | 96 | 1 | B | Data Induk dan Skema | Ekspor data induk ke format terstruktur | 30 | **Uji:** Berkas hasil ekspor dapat dibuka ulang tanpa karakter rusak. / Jumlah baris berkas sama dengan jumlah data pada layar. |
| [ ] | 97 | 2 | B | Transaksi dan Proses Bisnis | Cetak dokumen transaksi dengan templat | 34 | **Uji:** Dokumen cetak sama persis dengan data tersimpan. / Mencetak ulang dokumen tidak mengubah nomor atau isinya. |
| [x] | 108 | 2 | A | Audit, Log, dan Kepatuhan | Pemberitahuan keamanan kepada pengguna | 06 | **Uji:** Setiap kejadian pemicu menghasilkan satu pemberitahuan. / Pemberitahuan tidak memuat kata sandi atau token. |
| [x] | 121 | 2 | B | Integrasi Kecerdasan Buatan | Ringkasan otomatis dokumen atau laporan | 118 | **Uji:** Ringkasan tersimpan dan tidak dibuat ulang bila dokumen tidak berubah. / Pengguna dapat menandai ringkasan sebagai kurang tepat. |
| [x] | 124 | 2 | B | Integrasi Kecerdasan Buatan | Kuota dan batas penggunaan per pengguna | 118, 15 | **Uji:** Pemanggilan melewati kuota ditolak sebelum menghubungi layanan. / Kuota dapat diubah pengelola dan perubahannya tercatat. |
| [x] | 125 | 3 | B | Integrasi Kecerdasan Buatan | Penyamaran data sensitif sebelum dikirim | 118 | **Rencana:** Nama, nomor HP, dan IMEI disamarkan sebelum dikirim ke LLM lalu dipulihkan pada jawaban. **Uji:** Perintah yang tercatat ke layanan luar tidak memuat data sensitif asli. / Jawaban akhir tetap menampilkan data yang benar kepada pengguna berhak. |
| [ ] | 130 | 3 | B | Integrasi Layanan dan API | Kunci API per pengguna | 129, 02 | **Rencana:** Pengguna membuat dan mencabut kunci API; hanya hash tersimpan dan kunci tampil sekali. **Uji:** Kunci dicabut langsung tidak berlaku. / Tabel tidak menyimpan kunci asli. |
| [ ] | 133 | 3 | B | Integrasi Layanan dan API | Surel keluar lewat antrean tabel | 01 | **Rencana:** email_outbox di database; worker queue mengirim dengan status terkirim, gagal, atau dicoba ulang. **Uji:** Gagal kirim tidak menggagalkan transaksi utama dan tercatat. / Surel tidak terkirim dua kali walau pekerja berjalan ganda. |
| [ ] | 134 | 2 | B | Integrasi Layanan dan API | Integrasi layanan publik dengan cache | — | **Uji:** Layanan yang mati tidak membuat halaman rusak. / Panggilan berulang memakai cache selama masa berlaku. |
| [ ] | 152 | 1 | B | Pengalaman Pengguna dan Fitur Pendukung | Preferensi notifikasi per pengguna | 151 | **Uji:** Jenis yang dimatikan tidak lagi dikirim. / Pengaturan awal wajar untuk pengguna baru. |
| [ ] | 157 | 2 | B | Pengalaman Pengguna dan Fitur Pendukung | Halaman responsif dan aksesibilitas dasar | — | **Uji:** Tidak ada geser horizontal pada lebar telepon. / Semua kontrol dapat dijangkau papan ketik dan berlabel. |

## Minggu 13 — 65 poin

*Persetujuan, pembatalan, API, trigger, asisten AI, indeks dan EXPLAIN.*

| Selesai | # | Poin | PJ | Tab | Fitur | Prasyarat | Rencana REPARA dan uji penerimaan |
|---|---|---|---|---|---|---|---|
| [ ] | 10 | 3 | A | Login dan Autentikasi | Verifikasi dua langkah dengan kode sekali pakai | 03 | **Rencana:** Kode OTP 6 digit sekali pakai, disimpan hash, berlaku 5 menit, dikirim lewat email_outbox. **Uji:** Masuk tanpa kode yang benar ditolak walaupun kata sandi benar. / Kode kedaluwarsa dan tidak dapat dipakai ulang. |
| [ ] | 22 | 2 | A | Pengguna, Peran, dan Hak Akses | Persetujuan perubahan hak akses dan catatannya | 14 | **Uji:** Perubahan hak sensitif tidak berlaku sebelum disetujui. / Pengaju dan penyetuju tercatat dan tidak boleh orang yang sama. |
| [ ] | 37 | 3 | B | Transaksi dan Proses Bisnis | Alur status dokumen dengan aturan perpindahan | 34 | **Rencana:** Status diajukan sampai selesai diatur tabel status_transitions; perpindahan tidak sah ditolak. **Uji:** Perpindahan status terlarang ditolak. / Riwayat perpindahan (siapa dan kapan) tersimpan dan dokumen selesai tidak bisa diubah. |
| [ ] | 41 | 3 | B | Transaksi dan Proses Bisnis | Pencegahan pengiriman ganda dengan kunci unik per permintaan (idempotensi) | 34 | **Rencana:** Setiap formulir membawa idempotency_key unik; klik ganda mengembalikan pesanan yang sama. **Uji:** Dua permintaan identik menghasilkan satu dokumen. / Permintaan berbeda tetap menghasilkan dokumen berbeda. |
| [ ] | 42 | 2 | B | Transaksi dan Proses Bisnis | Lampiran dokumen pada transaksi | 34 | **Uji:** Berkas dengan jenis atau ukuran terlarang ditolak. / Lampiran terhubung ke dokumennya dan ikut terhapus atau terarsip bersamanya. |
| [ ] | 48 | 3 | B | Laporan dan Analitik | Laporan perbandingan antarperiode | 46 | **Rencana:** Pendapatan mitra bulan ini dibanding bulan lalu dengan selisih dan persentase perubahan. **Uji:** Laporan memuat nilai tiap periode, selisih, dan persentase. / Periode tanpa data ditangani tanpa kesalahan atau pembagian nol. |
| [ ] | 52 | 1 | B | Laporan dan Analitik | Ekspor laporan ke berkas lembar kerja dan cetak | 45 | **Uji:** Berkas unduhan dapat dibuka di lembar kerja dengan kolom benar. / Hasil cetak tidak memotong kolom. |
| [ ] | 53 | 2 | B | Laporan dan Analitik | Laporan menyesuaikan hak akses peran | 45, 14 | **Uji:** Dua peran melihat isi laporan berbeda sesuai hak. / Angka total sesuai dengan data yang boleh dilihat peran itu. |
| [ ] | 62 | 2 | A | Audit, Log, dan Kepatuhan | Jejak persetujuan dan keputusan pada dokumen penting | 37, 54 | **Uji:** Setiap keputusan memiliki pelaku, waktu, dan alasan. / Keputusan tidak bisa diubah setelah dicatat. |
| [ ] | 64 | 3 | A | Logika di Dalam Basis Data | Prosedur tersimpan di basis data (stored procedure) untuk proses utama | 34 | **Rencana:** sp_ajukan_servis dan sp_buat_estimasi menjalankan validasi serta penulisan multi tabel di database. **Uji:** Web memanggil procedure, bukan menyusun banyak query sendiri. / Tiga skenario uji (berhasil, gagal aturan, data tidak ada) terdokumentasi. |
| [ ] | 65 | 3 | A | Logika di Dalam Basis Data | Parameter keluaran dan penanganan kesalahan terstruktur | 64 | **Rencana:** Procedure mengembalikan p_kode dan p_pesan; SIGNAL SQLSTATE 45000 untuk stok kurang atau status salah. **Uji:** Setiap kegagalan menghasilkan kode dan pesan yang berbeda. / Aplikasi menampilkan pesan sesuai kode, bukan teks teknis. |
| [ ] | 66 | 3 | A | Logika di Dalam Basis Data | Trigger validasi dan penjaga stok | 36 | **Rencana:** Trigger BEFORE UPDATE spare_parts menolak stok negatif dan perpindahan status ilegal. **Uji:** Perubahan melanggar aturan ditolak walau dikirim langsung lewat alat basis data. / Perubahan yang sah tidak terganggu. |
| [ ] | 67 | 2 | A | Logika di Dalam Basis Data | Trigger penghitung otomatis: total, saldo, dan nomor | 34 | **Uji:** Total dokumen selalu cocok dengan jumlah rincian. / Mengubah atau menghapus rincian memperbarui total. |
| [ ] | 73 | 3 | A | Kinerja, Pemulihan, dan Mutu | Analisis EXPLAIN dan indeks dengan bukti sebelum dan sesudah | 72 | **Rencana:** Seed 50.000 pesanan; EXPLAIN riwayat pesanan sebelum dan sesudah indeks customer_id, status, created_at. **Uji:** Minimal dua query lambat teridentifikasi dengan rencana eksekusi sebelum perbaikan. / Rencana dan waktu sesudah perbaikan lebih baik dan hasil query tetap sama. |
| [ ] | 74 | 2 | A | Kinerja, Pemulihan, dan Mutu | Pemantauan query lambat dan daftar tindak lanjut | 72 | **Uji:** Log query lambat aktif dan memuat minimal tiga query dari pengujian. / Setiap query memiliki tindak lanjut tertulis. |
| [ ] | 98 | 3 | B | Transaksi dan Proses Bisnis | Simulasi pembayaran dengan penyedia pembayaran | 37 | **Rencana:** Penyedia pembayaran simulasi mengubah status lewat webhook: menunggu, berhasil, gagal, kedaluwarsa. **Uji:** Panggilan balik palsu tanpa tanda tangan yang benar ditolak. / Panggilan balik ganda tidak memproses pembayaran dua kali. |
| [ ] | 103 | 2 | B | Laporan dan Analitik | Grafik interaktif pada dashboard | 47 | **Uji:** Grafik berubah sesuai penyaring dan angkanya cocok dengan tabel. / Grafik tetap terbaca pada layar telepon. |
| [ ] | 106 | 3 | B | Laporan dan Analitik | Analitik tren dengan fungsi jendela | 46 | **Rencana:** Fungsi jendela menghitung total berjalan pendapatan dan peringkat teknisi per bulan. **Uji:** Total berjalan dan selisih periode cocok dengan hitungan manual. / Satu kueri menggantikan beberapa kueri bertumpuk. |
| [ ] | 112 | 3 | A | Logika di Dalam Basis Data | Transaksi bersarang dengan savepoint | 40 | **Rencana:** Savepoint per item suku cadang; item kosong dilewati dan dilaporkan, item lain tetap diproses. **Uji:** Kegagalan satu rincian hanya membatalkan rincian itu bila diizinkan aturan bisnis. / Skenario berhasil dan gagal terdokumentasi dengan hasil tiap tabel. |
| [ ] | 119 | 3 | B | Integrasi Kecerdasan Buatan | Asisten tanya jawab dengan konteks data pengguna | 118 | **Rencana:** Asisten AI menjawab gejala dengan konteks perangkat dan riwayat servis milik pelanggan itu sendiri. **Uji:** Pertanyaan tentang data milik pengguna lain ditolak atau tidak dijawab dengan data itu. / Jawaban memuat rujukan ke data sumber yang dipakai. |
| [ ] | 136 | 3 | B | Integrasi Layanan dan API | Antrean pekerjaan latar | 01 | **Rencana:** Tabel jobs menampung laporan besar dan impor yang dijalankan worker terpisah dengan status. **Uji:** Pengguna melihat status pekerjaannya dari menunggu sampai selesai. / Pekerjaan gagal dicoba ulang sampai batas lalu ditandai gagal. |
| [ ] | 137 | 2 | B | Integrasi Layanan dan API | Pembatasan laju permintaan | 129 | **Uji:** Permintaan melewati batas menerima 429 dan waktu tunggu. / Pengguna lain tidak terpengaruh. |
| [ ] | 143 | 3 | A | Keamanan Aplikasi dan Data | Enkripsi kolom data pribadi | 01 | **Rencana:** Kolom nomor HP dan alamat pelanggan dienkripsi dengan kunci terpisah memakai encrypted cast. **Uji:** Isi tabel tidak terbaca tanpa kunci aplikasi. / Kunci tidak disimpan di basis data yang sama. |
| [ ] | 148 | 2 | A | Keamanan Aplikasi dan Data | Persetujuan dan hak hapus data pengguna | 01 | **Uji:** Persetujuan tercatat dengan versi kebijakan dan waktunya. / Permintaan hapus memiliki status dan batas waktu. |
| [ ] | 159 | 2 | B | Pengalaman Pengguna dan Fitur Pendukung | Komentar pada dokumen dengan penyebutan pengguna | 34 | **Uji:** Penyebutan hanya berlaku untuk pengguna yang berhak melihat dokumen. / Penghapusan komentar meninggalkan jejak. |
| [ ] | 160 | 2 | B | Pengalaman Pengguna dan Fitur Pendukung | Aktivitas terbaru pengguna | 56 | **Uji:** Aktivitas ditampilkan berurutan waktu dan sesuai hak. / Memuat halaman tetap cepat pada log besar. |

## Minggu 14 — 61 poin

*Pengerasan: akun DB berlapis, hak sementara, versi API, enkripsi, penyamaran.*

| Selesai | # | Poin | PJ | Tab | Fitur | Prasyarat | Rencana REPARA dan uji penerimaan |
|---|---|---|---|---|---|---|---|
| [ ] | 19 | 3 | A | Pengguna, Peran, dan Hak Akses | Akun basis data berlapis menurut peran (hak minimum) | 14 | **Rencana:** Tiga koneksi database: repara_app, repara_report, repara_audit dengan GRANT minimum masing-masing. **Uji:** Ada minimal dua akun basis data dengan hak berbeda dan perintah yang melampaui hak ditolak. / Aplikasi tetap berjalan normal dengan akun berhak terbatas. |
| [ ] | 20 | 2 | A | Pengguna, Peran, dan Hak Akses | Matriks hak akses terdokumentasi dan diuji positif serta negatif | 19 | **Uji:** Setiap sel matriks memiliki hasil uji yang sesuai. / Uji negatif (yang harus ditolak) memiliki bukti penolakan. |
| [ ] | 21 | 3 | A | Pengguna, Peran, dan Hak Akses | Pemberian hak sementara dengan tanggal berakhir | 14 | **Rencana:** user_roles punya valid_until; teknisi pengganti diberi hak sementara yang berhenti otomatis. **Uji:** Hak sementara berlaku sampai tanggal berakhir lalu otomatis tidak berlaku. / Pemberian dan pencabutan tercatat. |
| [ ] | 38 | 3 | B | Transaksi dan Proses Bisnis | Persetujuan bertingkat berdasarkan nilai transaksi | 37, 14 | **Rencana:** Estimasi di atas ambang rupiah wajib disetujui Mitra Pemilik; ambang di tabel approval_rules. **Uji:** Dokumen kecil dan besar menempuh jumlah persetujuan yang berbeda. / Persetujuan tidak dapat dilakukan oleh pembuat dokumen. |
| [ ] | 39 | 3 | B | Transaksi dan Proses Bisnis | Pembatalan yang membalik stok atau saldo | 34, 36 | **Rencana:** Pembatalan memanggil procedure yang mengembalikan stok lewat mutasi reversal, tidak bisa dua kali. **Uji:** Stok setelah pembatalan sama dengan sebelum dokumen dibuat. / Pembatalan kedua ditolak dan mutasi pembalik tercatat. |
| [ ] | 43 | 2 | B | Transaksi dan Proses Bisnis | Tenggat dan pengingat dokumen yang terlambat | 37 | **Uji:** Dokumen yang melewati tenggat muncul pada daftar terlambat. / Perhitungan keterlambatan cocok dengan hitungan manual. |
| [ ] | 49 | 3 | B | Laporan dan Analitik | Tabel silang per periode dan kategori | 46 | **Rencana:** Tabel silang kategori kerusakan pada baris dan bulan pada kolom berisi jumlah pesanan. **Uji:** Tabel silang cocok dengan rekap per kategori dan per periode. / Penambahan periode baru tidak memerlukan perubahan struktur tabel basis data. |
| [ ] | 51 | 2 | B | Laporan dan Analitik | Penyaring laporan dinamis yang aman dari penyisipan perintah | 45 | **Uji:** Masukan urutan atau kolom berbahaya ditolak. / Semua kombinasi penyaring yang sah menghasilkan hasil benar. |
| [ ] | 58 | 3 | A | Audit, Log, dan Kepatuhan | Log yang tidak bisa diubah: akun aplikasi hanya boleh menambah | 54, 19 | **Rencana:** Akun repara_audit hanya punya INSERT pada audit_logs; UPDATE dan DELETE dicabut. **Uji:** Percobaan mengubah atau menghapus log dengan akun aplikasi ditolak basis data. / Penambahan log tetap berjalan normal. |
| [ ] | 86 | 3 | A | Login dan Autentikasi | Penggabungan akun saat surel sudah terdaftar | 83 | **Rencana:** Bila email Google sudah terdaftar, minta sandi akun lama sebelum menautkan akun. **Uji:** Masuk sosial dengan surel yang sudah ada tidak otomatis memberi akses ke akun lama. / Penggabungan hanya terjadi setelah kata sandi atau tautan verifikasi akun lama dibuktikan. |
| [ ] | 90 | 3 | A | Pengguna, Peran, dan Hak Akses | Pemisahan data antarorganisasi (multi organisasi) | 18 | **Rencana:** organization_id pada semua tabel mitra; uji silang membuktikan Mitra A tidak bisa membaca Mitra B. **Uji:** Pengguna organisasi A tidak pernah melihat data organisasi B, termasuk lewat alamat langsung. / Seluruh tabel inti memuat kolom organisasi dan indeks yang sesuai. |
| [ ] | 92 | 3 | A | Pengguna, Peran, dan Hak Akses | Pemisahan tugas pada dokumen penting | 38, 14 | **Rencana:** Teknisi pembuat estimasi tidak boleh menyetujui estimasi yang sama; dicek di procedure dan policy. **Uji:** Percobaan menyetujui dokumen sendiri ditolak, termasuk lewat panggilan langsung. / Aturan juga dijaga oleh batasan di basis data, bukan hanya aplikasi. |
| [ ] | 99 | 3 | B | Transaksi dan Proses Bisnis | Retur dan pengembalian dana sebagian | 39 | **Rencana:** Retur sebagian: suku cadang belum terpasang dikembalikan ke stok dan dana dikembalikan proporsional. **Uji:** Jumlah retur tidak bisa melebihi jumlah yang dibeli dikurangi retur sebelumnya. / Stok dan saldo setelah retur sama dengan hitungan manual. |
| [ ] | 101 | 3 | B | Transaksi dan Proses Bisnis | Penahanan stok sementara dengan batas waktu | 36 | **Rencana:** Suku cadang estimasi disetujui ditahan 30 menit dan dilepas otomatis bila pembayaran tidak selesai. **Uji:** Stok yang ditahan tidak dapat dibeli pengguna lain sampai dilepas. / Penahanan kedaluwarsa melepas stok tanpa campur tangan manusia. |
| [ ] | 110 | 2 | A | Audit, Log, dan Kepatuhan | Penelusuran riwayat satu dokumen dari awal sampai akhir | 62 | **Uji:** Seluruh kejadian dokumen tampil berurutan waktu dengan pelakunya. / Dokumen tanpa riwayat menampilkan pesan yang jelas. |
| [ ] | 111 | 2 | A | Logika di Dalam Basis Data | View berlapis untuk membatasi kolom dan baris per peran | 19 | **Uji:** Akun peran tidak dapat membaca tabel dasar secara langsung. / View menampilkan hanya baris dan kolom yang diizinkan. |
| [ ] | 115 | 2 | A | Kinerja, Pemulihan, dan Mutu | Penyimpanan sementara hasil kueri berat | 73 | **Uji:** Permintaan kedua jauh lebih cepat dan tercatat. / Setelah data berubah, hasil lama tidak lagi ditampilkan. |
| [ ] | 120 | 3 | B | Integrasi Kecerdasan Buatan | Pertanyaan bahasa sehari-hari diubah menjadi kueri aman | 118, 19 | **Rencana:** Pertanyaan sehari-hari mitra diubah menjadi SELECT pada view diizinkan, divalidasi sebelum dijalankan. **Uji:** Perintah selain baca (hapus, ubah) dari keluaran model ditolak. / Kueri hanya menjangkau view yang diizinkan untuk peran pengguna. |
| [ ] | 128 | 3 | B | Integrasi Kecerdasan Buatan | Pemanggilan fungsi terdaftar oleh asisten | 119, 16 | **Rencana:** Asisten hanya boleh memanggil fungsi terdaftar cek_status_pesanan, cek_garansi, cari_mitra dengan batas parameter. **Uji:** Fungsi di luar daftar atau di luar izin peran ditolak. / Setiap pemanggilan fungsi tercatat bersama parameter dan hasilnya. |
| [ ] | 131 | 1 | B | Integrasi Layanan dan API | Dokumentasi API dengan contoh pemanggilan | 129 | **Uji:** Setiap endpoint punya contoh yang dapat dijalankan. / Dokumen sama dengan perilaku sebenarnya. |
| [ ] | 132 | 3 | B | Integrasi Layanan dan API | Webhook keluar bertanda tangan dengan percobaan ulang | 129 | **Rencana:** Webhook keluar ke URL mitra saat status berubah, ditandatangani HMAC dan dicoba ulang tiga kali. **Uji:** Penerima dapat memverifikasi tanda tangan. / Kegagalan dicoba ulang dengan jeda bertambah dan berhenti setelah batas. |
| [ ] | 155 | 3 | B | Pengalaman Pengguna dan Fitur Pendukung | Pengelolaan berkas dengan versi dan kuota | 144 | **Rencana:** Foto kerusakan berversi: unggah ulang membuat versi baru, pratinjau, dan kuota 50 MB per pelanggan. **Uji:** Versi lama dapat dipulihkan. / Unggahan melebihi kuota ditolak. |
| [ ] | 163 | 3 | B | Operasional dan Mutu Perangkat Lunak | Uji otomatis prosedur dan fungsi basis data | 64 | **Rencana:** Uji otomatis procedure dan function utama dengan data yang diketahui dan hasil dibandingkan. **Uji:** Mengubah rumus pada fungsi membuat uji gagal. / Hasil uji tampil ringkas lulus atau gagal. |

## Minggu 15 — 56 poin

*Audit lanjutan, uji otomatis, event terjadwal, evaluasi AI, penutupan periode.*

| Selesai | # | Poin | PJ | Tab | Fitur | Prasyarat | Rencana REPARA dan uji penerimaan |
|---|---|---|---|---|---|---|---|
| [ ] | 44 | 3 | B | Transaksi dan Proses Bisnis | Penutupan periode: data periode terkunci tidak bisa diubah | 37 | **Rencana:** accounting_periods; periode tertutup mengunci pembayaran dan pesanan lewat trigger penolak. **Uji:** Perubahan pada periode tertutup ditolak walaupun dikirim langsung ke basis data. / Pembukaan kembali periode tercatat beserta alasannya. |
| [ ] | 50 | 3 | B | Laporan dan Analitik | Tabel ringkasan yang diperbarui terjadwal untuk laporan cepat | 46 | **Rencana:** summary_daily_revenue diperbarui terjadwal agar dashboard mitra terbuka cepat. **Uji:** Laporan membaca tabel ringkasan dan jauh lebih cepat dari query asli. / Pembaruan ringkasan menghasilkan angka yang sama dengan query asli. |
| [ ] | 59 | 2 | A | Audit, Log, dan Kepatuhan | Laporan audit: siapa mengubah apa pada rentang waktu | 54 | **Uji:** Penelusuran satu data menampilkan seluruh riwayat perubahannya. / Penyaring pengguna dan tanggal bekerja benar. |
| [ ] | 60 | 3 | A | Audit, Log, dan Kepatuhan | Deteksi aktivitas mencurigakan | 06, 56 | **Rencana:** Aturan menandai lima gagal login dari satu IP dalam sepuluh menit; hasilnya ke security_alerts. **Uji:** Pola yang disimulasikan menghasilkan penanda atau peringatan. / Aktivitas normal tidak memicu penanda. |
| [ ] | 68 | 3 | A | Logika di Dalam Basis Data | Event terjadwal untuk rekap harian | 46 | **Rencana:** Event harian pukul 00:05 mengisi ringkasan pendapatan dan menutup pesanan kedaluwarsa. **Uji:** Event aktif dan menghasilkan rekap pada waktu yang ditentukan (diuji dengan jadwal singkat). / Event yang berjalan dua kali tidak menggandakan rekap. |
| [ ] | 69 | 3 | A | Logika di Dalam Basis Data | Prosedur batch dengan kursor | 64, 43 | **Rencana:** Procedure kursor menghitung biaya penitipan perangkat lewat 14 hari setelah selesai. **Uji:** Prosedur memproses seluruh dokumen yang memenuhi syarat dan hasilnya cocok dengan hitungan manual. / Prosedur aman dijalankan ulang tanpa menggandakan denda. |
| [ ] | 71 | 2 | A | Logika di Dalam Basis Data | Pustaka prosedur terdokumentasi dan diuji | 64 | **Uji:** Setiap objek tersimpan memiliki dokumentasi dan contoh pemakaian. / Skrip uji dapat dijalankan dan melaporkan lulus atau gagal. |
| [ ] | 77 | 3 | A | Kinerja, Pemulihan, dan Mutu | Pengujian dua sesi serentak (konkurensi) | 40 | **Rencana:** Dua sesi serentak berebut suku cadang terakhir memakai SELECT FOR UPDATE; satu harus ditolak jelas. **Uji:** Stok terakhir tidak terjual dua kali. / Skenario dua sesi terdokumentasi langkah demi langkah dengan penjelasan hasilnya. |
| [ ] | 78 | 2 | A | Kinerja, Pemulihan, dan Mutu | Pengujian beban sederhana pada halaman utama | 72 | **Uji:** Waktu respons pada beban uji tercatat dan dibandingkan sebelum dan sesudah perbaikan. / Tidak ada kesalahan basis data pada beban uji. |
| [ ] | 79 | 2 | A | Kinerja, Pemulihan, dan Mutu | Rencana pengujian dan hasil uji tiap fitur | — | **Uji:** Setiap fitur terpilih memiliki minimal satu skenario uji tertulis. / Hasil uji dan perbaikannya tercatat. |
| [ ] | 104 | 3 | B | Laporan dan Analitik | Laporan terjadwal dikirim lewat surel | 45 | **Rencana:** Laporan mingguan Mitra Pemilik masuk antrean email; kegagalan kirim dicoba ulang. **Uji:** Laporan terkirim sesuai jadwal ke penerima yang berhak saja. / Kegagalan kirim tercatat dan dicoba ulang dengan batas. |
| [ ] | 109 | 3 | A | Audit, Log, dan Kepatuhan | Rantai hash pada log untuk membuktikan keutuhan | 58 | **Rencana:** audit_logs punya prev_hash dan row_hash; halaman verifikasi mendeteksi baris yang diubah. **Uji:** Mengubah satu baris lama membuat pemeriksaan rantai gagal dan menunjuk lokasinya. / Pemeriksaan keutuhan dapat dijalankan dari halaman pengelola. |
| [ ] | 122 | 3 | B | Integrasi Kecerdasan Buatan | Pelabelan otomatis dengan koreksi manusia | 118 | **Rencana:** AI mengusulkan kategori kerusakan; teknisi mengoreksi dan koreksinya tersimpan di ai_feedback. **Uji:** Usulan, label akhir, dan pengoreksi tersimpan terpisah. / Laporan menunjukkan persentase usulan yang diterima. |
| [ ] | 126 | 3 | B | Integrasi Kecerdasan Buatan | Persetujuan manusia untuk keluaran berisiko | 119 | **Rencana:** Saran AI yang membuat draf estimasi menunggu persetujuan teknisi dan jejak keputusannya tercatat. **Uji:** Tindakan berisiko tidak berjalan sebelum disetujui. / Persetujuan dan penolakan tercatat lengkap dengan alasan. |
| [ ] | 127 | 3 | B | Integrasi Kecerdasan Buatan | Evaluasi mutu jawaban dengan kumpulan uji | 119 | **Rencana:** Tiga puluh pertanyaan uji dengan jawaban acuan dijalankan ulang tiap perubahan prompt; skor disimpan. **Uji:** Laporan skor antarversi tersedia dan menunjukkan kenaikan atau penurunan. / Minimal dua puluh pertanyaan uji terdokumentasi. |
| [ ] | 138 | 2 | B | Integrasi Layanan dan API | Pengujian kontrak API otomatis | 129 | **Uji:** Mengubah nama kolom jawaban membuat uji gagal. / Seluruh endpoint tercakup. |
| [ ] | 139 | 3 | B | Integrasi Layanan dan API | Versi API tanpa merusak klien lama | 129 | **Rencana:** API v1 dan v2 berjalan bersamaan; v2 mengubah format estimasi tanpa merusak klien lama. **Uji:** Klien versi satu tetap berfungsi setelah versi dua rilis. / Perbedaan versi terdokumentasi. |
| [ ] | 147 | 3 | A | Keamanan Aplikasi dan Data | Pemeriksaan kerentanan mandiri dan perbaikan | 140, 141, 142 | **Rencana:** Pemeriksaan mandiri terhadap OWASP Top 10; temuan dicatat lalu diuji ulang setelah perbaikan. **Uji:** Daftar temuan, tingkat risiko, dan status perbaikan terdokumentasi. / Uji ulang membuktikan temuan utama sudah tertutup. |
| [ ] | 149 | 2 | A | Keamanan Aplikasi dan Data | Penyamaran data pada tampilan dan ekspor | 143 | **Uji:** Pengguna tanpa hak melihat data tersamarkan di layar dan di berkas ekspor. / Pengguna berhak dapat melihat data penuh dan tercatat di log. |
| [ ] | 156 | 2 | B | Pengalaman Pengguna dan Fitur Pendukung | Ekspor data pribadi pengguna | 148 | **Uji:** Berkas memuat seluruh data milik pengguna dan tidak memuat data orang lain. / Permintaan ekspor tercatat. |
| [ ] | 164 | 3 | B | Operasional dan Mutu Perangkat Lunak | Uji otomatis alur utama web | 79 | **Rencana:** Uji alur utama: daftar, masuk, ajukan servis, setujui estimasi, bayar simulasi. **Uji:** Alur utama lulus dari awal sampai akhir. / Kegagalan menunjuk langkah yang salah. |

## Minggu 16 — 19 poin

*Demonstrasi: backup, restore, PITR, uji penuh, demo yang dilatih.*

| Selesai | # | Poin | PJ | Tab | Fitur | Prasyarat | Rencana REPARA dan uji penerimaan |
|---|---|---|---|---|---|---|---|
| [ ] | 75 | 3 | A | Kinerja, Pemulihan, dan Mutu | Backup terjadwal dan restore yang terbukti | 23 | **Rencana:** Backup mysqldump terjadwal, restore ke repara_restore, bandingkan jumlah baris tabel utama. **Uji:** Hasil pemulihan memiliki jumlah tabel dan baris yang sama dengan sumber. / Web berjalan normal pada basis data hasil pemulihan. |
| [ ] | 76 | 3 | A | Kinerja, Pemulihan, dan Mutu | Pemulihan ke titik waktu tertentu dengan catatan perubahan biner | 75 | **Rencana:** Aktifkan binlog, restore backup penuh lalu replay binlog sampai sebelum DELETE yang disengaja. **Uji:** Kesalahan yang disimulasikan dapat dipulihkan sampai sesaat sebelumnya. / Langkah pemulihan terdokumentasi dan dapat diulang. |
| [ ] | 80 | 1 | A | Kinerja, Pemulihan, dan Mutu | Dokumentasi arsitektur dan panduan pemasangan | — | **Uji:** Orang lain dapat memasang aplikasi dari nol mengikuti panduan. / Arsitektur digambarkan lengkap dengan alur data. |
| [ ] | 81 | 2 | A | Kinerja, Pemulihan, dan Mutu | Rencana pemulihan bencana dan uji simulasinya | 75 | **Uji:** Rencana memuat langkah, penanggung jawab, dan target waktu pemulihan. / Simulasi pemulihan dijalankan dan hasilnya dicatat. |
| [ ] | 117 | 2 | A | Kinerja, Pemulihan, dan Mutu | Halaman status dan pemeriksaan kesehatan | — | **Uji:** Bila basis data dimatikan, halaman status menunjukkan masalah dengan jelas. / Halaman status hanya dapat dibuka pengelola. |
| [ ] | 165 | 3 | B | Operasional dan Mutu Perangkat Lunak | Satu perintah untuk seluruh uji | 163, 164 | **Rencana:** Satu perintah composer test menjalankan seluruh uji dan menghasilkan laporan. **Uji:** Satu perintah menjalankan seluruh uji dan memberi kode keluar sesuai hasil. / Laporan hasil tersimpan sebagai bukti. |
| [ ] | 166 | 1 | B | Operasional dan Mutu Perangkat Lunak | Versi rilis dan catatan perubahan di Git | — | **Uji:** Riwayat Git menunjukkan kontribusi kedua anggota. / Setiap rilis diberi label dan catatan. |
| [ ] | 167 | 2 | B | Operasional dan Mutu Perangkat Lunak | Pemantauan galat dan pemberitahuan pengelola | 57 | **Uji:** Galat simulasi memicu pemberitahuan dalam waktu singkat. / Pemberitahuan tidak membocorkan data rahasia. |
| [ ] | 168 | 1 | B | Operasional dan Mutu Perangkat Lunak | Panduan pengguna per peran | — | **Uji:** Setiap peran punya panduan langkah demi langkah. / Orang di luar tim dapat menyelesaikan tugas utama dengan panduan. |
| [ ] | 170 | 1 | B | Operasional dan Mutu Perangkat Lunak | Skenario demonstrasi akhir yang dilatih | — | **Uji:** Naskah memuat urutan, waktu, dan pembagian bicara. / Demonstrasi dilatih dan berjalan sesuai waktu. |

## 19 fitur yang sengaja dilewati

Tidak ada yang menjadi prasyarat fitur lain, dan semua tab tetap di atas batas 85%.

| # | Poin | Tab | Fitur |
|---|---|---|---|
| 61 | 2 | Audit, Log, dan Kepatuhan | Retensi dan pengarsipan log lama |
| 84 | 2 | Login dan Autentikasi | Masuk dengan Facebook dan X |
| 87 | 2 | Login dan Autentikasi | Masuk tanpa kata sandi lewat tautan sekali pakai |
| 88 | 2 | Login dan Autentikasi | Daftar perangkat tepercaya |
| 91 | 2 | Pengguna, Peran, dan Hak Akses | Tinjauan hak akses berkala |
| 93 | 3 | Data Induk dan Skema | Konversi satuan dan mata uang dengan tabel kurs berlaku |
| 95 | 3 | Data Induk dan Skema | Penggabungan data ganda |
| 100 | 3 | Transaksi dan Proses Bisnis | Transaksi berulang terjadwal |
| 102 | 2 | Transaksi dan Proses Bisnis | Diskon dan promosi yang dapat dikonfigurasi |
| 105 | 1 | Laporan dan Analitik | Penyimpanan laporan favorit per pengguna |
| 107 | 2 | Laporan dan Analitik | Perkiraan sederhana dari data riwayat |
| 113 | 3 | Logika di Dalam Basis Data | Prosedur anonimisasi dan penghapusan data pribadi |
| 114 | 3 | Kinerja, Pemulihan, dan Mutu | Partisi tabel besar |
| 116 | 3 | Kinerja, Pemulihan, dan Mutu | Salinan baca (replikasi) pada dua instans basis data |
| 123 | 3 | Integrasi Kecerdasan Buatan | Pencarian makna (semantik) dengan vektor tersimpan |
| 135 | 3 | Integrasi Layanan dan API | Impor data dari API luar terjadwal |
| 150 | 3 | Keamanan Aplikasi dan Data | Rotasi kunci enkripsi |
| 158 | 3 | Pengalaman Pengguna dan Fitur Pendukung | Antarmuka dua bahasa dengan teks di basis data |
| 169 | 2 | Operasional dan Mutu Perangkat Lunak | Tinjauan kode silang dengan daftar periksa |
