# AGENTS.md — REPARA

Panduan untuk agen AI (Claude Code, Cursor, Copilot, Codex, dll.) dan manusia yang mengerjakan repositori ini. Baca seluruhnya sebelum menulis kode.

## 1. Apa proyek ini
**REPARA** adalah marketplace servis perangkat (HP, laptop, PC, printer) berbasis web dengan konsultasi AI. Ini tugas kuliah **Pemrograman Basis Data** (Politeknik Negeri Lampung) dengan kontrak 151 fitur dalam minggu 10–16. Dua anggota: **A** (ketua) dan **B**.

Nilai proyek ada di **logika di dalam database** (procedure, trigger, event, transaksi, indeks, backup), bukan di tampilan. Jangan memindahkan aturan bisnis penting ke PHP.

Dokumen acuan (baca sesuai kebutuhan, jangan mengarang di luar ini):
- `docs/PROJECT_IDEA.md` — konsep, persona, skenario demo.
- `docs/PRD.md` — kebutuhan, alur, model data, logika database, roadmap.
- `docs/BACKLOG.md` — **daftar kerja 151 fitur** per minggu beserta uji penerimaan. Kerjakan dari sini.

## 2. Stack (jangan diganti tanpa persetujuan tim)
| Bagian | Pilihan |
|---|---|
| Framework | Laravel 13 (butuh PHP ≥ 8.3). Bila PHP XAMPP hanya 8.2, pakai Laravel 12. Cek `php -v` dulu. |
| Database | MariaDB bawaan XAMPP (kompatibel MySQL). Tidak memakai fitur khusus MySQL 8 atau tipe VECTOR. |
| Tampilan | Blade + Bootstrap 5 + Vite. **Bukan** React, Inertia, Livewire, atau SPA. |
| Grafik | Chart.js (via npm). |
| Peta | Leaflet + OpenStreetMap. |
| Uji | PHPUnit atau Pest, satu saja (default Laravel). |
| Antrean/sesi | Driver `database` (tabel `jobs`, `sessions`). Tanpa Redis. |
| AI | API LLM dipanggil hanya dari backend lewat `App\Services\Ai\AiGateway`. |
| Pembayaran | Penyedia **simulasi** buatan sendiri dengan webhook. |

## 3. Pengaturan lingkungan (XAMPP, Windows/Linux)
1. Nyalakan Apache dan MySQL di XAMPP; pastikan `php` ada di PATH dan `php -v` sesuai bagian 2.
2. Aktifkan ekstensi di `php.ini`: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `curl`, `zip`, `intl`, `sodium`.
3. Di `my.ini` XAMPP (folder `mysql/bin`), tambahkan di `[mysqld]` lalu restart MySQL:
   ```
   event_scheduler=ON
   log_bin=mysql-bin
   binlog_format=ROW
   server_id=1
   slow_query_log=1
   long_query_time=0.5
   ```
4. Buat dua database: `repara` dan `repara_test`. Buat akun `repara_app`, `repara_report`, `repara_audit` dengan hak minimum (lihat fitur #19, #58). Selama pengembangan awal boleh memakai satu akun, tetapi **konfigurasi koneksi harus dipisah sejak awal** (`config/database.php`, tiga koneksi).
5. `composer install`, `npm install`, `cp .env.example .env`, `php artisan key:generate`, `php artisan migrate --seed`.
6. Jalankan: `php artisan serve`, `npm run dev`, `php artisan queue:work`, `php artisan schedule:work` (empat terminal).
7. `.env` **tidak boleh** di-commit. Kunci LLM, kata sandi DB, dan `APP_KEY` hanya di `.env`.

Zona waktu: `APP_TIMEZONE=Asia/Jakarta`, sesi MySQL `+07:00`. Mata uang rupiah disimpan `DECIMAL(14,2)`, jangan float.

## 4. Struktur direktori
```
app/Http/Controllers/        tipis; panggil Service
app/Http/Middleware/         izin berbasis tabel permissions
app/Models/                  Eloquent untuk baca dan CRUD sederhana
app/Policies/                otorisasi di sisi server
app/Services/                logika aplikasi; Ai/AiGateway, Payment/SimulatedGateway
app/Jobs/                    pekerjaan antrean
database/migrations/         DDL bernomor; satu perubahan = satu berkas baru
database/sql/{functions,procedures,triggers,events,views}/   SQL mentah routine
database/seeders/            data awal dan generator 50.000 pesanan
resources/views/             Blade per peran: public, customer, partner, admin
routes/web.php, routes/api.php
tests/{Feature,Unit,Database}/
docs/                        PRD, ide proyek, backlog, kamus data, ERD, hasil uji
```

## 5. Aturan inti (WAJIB)

### Database-first
- Proses utama dijalankan **procedure** (`sp_ajukan_servis`, `sp_buat_estimasi`, `sp_setujui_estimasi`, `sp_batalkan_servis`, `sp_retur_servis`). Laravel hanya memanggil `DB::select('CALL sp_x(?, ?, @out)', [...])` lalu membaca parameter keluaran.
- Routine, trigger, event, dan view ditulis sebagai berkas `.sql` di `database/sql/...` lalu dimuat oleh migrasi dengan `DB::unprepared(file_get_contents(...))`. Pola: `DROP ... IF EXISTS` lalu `CREATE`. Tidak memakai `DELIMITER` (itu perintah klien, bukan SQL).
- Kesalahan bisnis dimunculkan dengan `SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '...'` dan ditangkap di PHP menjadi pesan ramah.
- Constraint (FK, UNIQUE, CHECK, DEFAULT) ditulis di DDL, bukan hanya di validasi PHP. Pilihan `ON DELETE` ditulis beserta alasannya di `docs/DATA_DICTIONARY.md`.
- Jangan mengedit migrasi yang sudah di-merge. Buat migrasi baru.
- Jangan memakai ORM untuk alur yang harus atomik. Gunakan procedure atau `DB::transaction` + `lockForUpdate()`.

### Keamanan (tidak bisa ditawar)
- Semua query berparameter. **Dilarang** menyambung input pengguna ke SQL, termasuk di `orderBy`, `whereRaw`, `selectRaw`. Kolom urutan dan penyaring dinamis harus lewat daftar putih.
- Setiap formulir pengubah data memakai `@csrf`. Keluaran Blade memakai `{{ }}`; `{!! !!}` dilarang kecuali ada alasan tertulis di PR.
- Izin dicek **di server** (middleware dan policy), bukan hanya menyembunyikan tombol. Setiap rute baru harus punya uji "ditolak untuk peran lain".
- Kata sandi memakai `Hash::make` (bcrypt/argon2, sudah berbumbu). Token (reset, OTP, kunci API) hanya disimpan sebagai hash.
- Berkas unggahan: daftar putih MIME dan ekstensi, batas ukuran, nama acak, simpan di `storage/app/private`, sajikan lewat controller yang memeriksa izin.
- Kolom sensitif (`phone`, `address`) memakai cast `encrypted`. IMEI dan nomor HP disamarkan di tampilan dan ekspor.
- Rahasia hanya dari `.env`. Jangan menaruh kunci di JavaScript sisi klien.

### AI
- Semua pemanggilan LLM lewat `AiGateway`. Ia wajib: memeriksa kuota harian pengguna, **menyamarkan** data pribadi sebelum kirim, mencatat ke `ai_call_logs` (pengguna, prompt, jawaban, token, biaya perkiraan, status, waktu), dan memulihkan data pada jawaban.
- AI memberi **rekomendasi awal, bukan diagnosis final**. Diagnosis dan biaya adalah keputusan Mitra; persetujuan estimasi ada pada Pelanggan. Pesan di UI harus menyatakan ini.
- Asisten hanya boleh memanggil fungsi yang terdaftar di tabel `ai_tools` (mis. `cek_status_pesanan`, `cek_garansi`, `cari_mitra`) dengan izin peran. Pertanyaan bahasa sehari-hari diubah menjadi `SELECT` yang divalidasi dan hanya menyentuh view `v_ai_*` melalui koneksi `repara_report`.
- Selama pengembangan dan uji, sediakan `FakeAiClient` agar uji tidak memanggil layanan sungguhan.

### Peran
`admin`, `mitra_pemilik`, `mitra_teknisi` (pewaris izin dari `roles.parent_id`), `pelanggan`. Pengguna melihat tiga peran utama; teknisi adalah sub-peran Mitra Usaha. Pembuat estimasi tidak boleh menyetujui estimasi yang sama (fitur #92).

## 6. Konvensi kode
- PHP mengikuti PSR-12; jalankan `./vendor/bin/pint` sebelum commit. Aktifkan `declare(strict_types=1)` pada berkas baru.
- Identifier kode, tabel, dan kolom memakai **bahasa Inggris snake_case** (`service_requests.created_at`). Teks tampilan, pesan kesalahan, dan komentar memakai **bahasa Indonesia**.
- Tabel jamak, kunci utama `id` BIGINT UNSIGNED, kunci asing `<tabel_tunggal>_id`. Tabel bisnis mitra wajib punya `organization_id`.
- Controller maksimal ~30 baris per aksi; logika ke Service atau procedure. Gunakan Form Request untuk validasi.
- Nama routine: `sp_` procedure, `fn_` function, `trg_<tabel>_<waktu>_<aksi>` trigger, `ev_` event, `v_` view.
- Jangan menambah paket Composer/npm tanpa alasan tertulis di PR (hemat waktu dan permukaan serangan).

## 7. Alur kerja agen
1. Ambil **satu** item dari `docs/BACKLOG.md` (urut minggu; hormati kolom Prasyarat). Baca uji penerimaannya.
2. Tulis rencana singkat (maks 5 baris) sebelum mengubah banyak berkas. Bila ada pilihan desain yang memengaruhi skema, **tanyakan dulu** ke manusia.
3. Implementasikan: migrasi, SQL routine, model, service, controller, view, rute, seeder bila perlu.
4. Tulis uji yang membuktikan uji penerimaan (positif **dan** negatif).
5. Jalankan `composer test` dan `./vendor/bin/pint`. Perbaiki sampai hijau.
6. Perbarui `docs/DATA_DICTIONARY.md` bila skema berubah, dan centang item di BACKLOG.
7. Commit kecil: `feat(#05): kunci akun setelah 5 gagal login`. Cabang: `feat/05-kunci-akun`. Setiap PR ditinjau anggota lain (fitur #169 dilewati, tetapi tinjauan silang tetap dilakukan).

### Definition of Done sebuah fitur
- [ ] Kode dan migrasi jalan dari database kosong (`php artisan migrate:fresh --seed`).
- [ ] Uji otomatis lulus, termasuk kasus gagal.
- [ ] Rute baru memiliki uji izin; tidak ada query tersambung teks.
- [ ] Aksi penting tercatat di audit atau log.
- [ ] Ada bukti demonstrasi (tangkapan layar, keluaran uji, atau `EXPLAIN`) di `docs/bukti/<nomor-fitur>/`.
- [ ] Item BACKLOG dicentang.

## 8. Perintah yang sering dipakai
```
php artisan migrate:fresh --seed        # bangun ulang dari nol
php artisan db:seed --class=LoadTestSeeder   # 50.000 pesanan (fitur #72)
composer test                           # seluruh uji (fitur #165)
./vendor/bin/pint                       # format kode
php artisan queue:work                  # worker antrean
php artisan schedule:work               # penjadwal (dev)
mysqldump -u root repara > backup.sql   # backup (fitur #75)
```

## 9. Jangan lakukan
- Jangan menyimpan logika bisnis penting hanya di PHP atau JavaScript.
- Jangan memakai `localStorage` untuk token, sesi, atau berkas pengguna. Sesi memakai cookie HttpOnly + tabel `sessions`.
- Jangan menjalankan `DROP`, `TRUNCATE`, atau `migrate:fresh` pada database selain `repara`, `repara_test`, `repara_restore`.
- Jangan menonaktifkan CSRF, CSP, atau pemeriksaan izin demi "mempercepat".
- Jangan menambah fitur di luar BACKLOG sebelum seluruh item minggu berjalan selesai.
- Jangan mengubah file kontrak (`Kontrak_Proyek/`) atau mengisinya dengan data palsu yang menyesatkan.
- Jangan mengerjakan 19 fitur yang sengaja dilewati (daftarnya di akhir BACKLOG) kecuali tim sepakat; itu menambah beban dan risiko jadwal.

## 10. Bila ragu
Berhenti dan tanya. Lebih baik satu pertanyaan singkat daripada satu migrasi yang salah di tengah jadwal tujuh minggu.

<!-- antislop:start -->
## antislop
For UI, copy, people, mobile layout, code comments, or a pixel clone from a reference, read these installed skill files directly (use these paths even if a same-named global skill exists):
- Core filter, UI, copy, or code comments: `antislop`: `.agents/skills/antislop/SKILL.md`
- UI / visual: `antislop-ui`: `.agents/skills/antislop-ui/SKILL.md`
- Copy & text: `antislop-copywriting`: `.agents/skills/antislop-copywriting/SKILL.md`
Before starting UI, web, copy, or code comment work, follow the core's "Two Usage Modes" section in strict order: explicit session instruction first, then global preference, then ask. A session instruction always wins. For a resolved mode, say `antislop active: <mode> (session override).` or `antislop active: <mode> (global preference).` once before presenting findings or making edits, using the actual mode and source. Acknowledging the user's request without naming the source does not replace this notice. For a task with no UI, copy, interface, or comment surface, do not load or apply antislop and do not ask the mode question.
Only an explicit choice of antislop during or after selects a session mode. A request to review, audit, or avoid file edits does not select a mode; read the global preference in that case. Another skill's mode does not select antislop's mode.
If the mode is unresolved, ask during/after and end the response; wait for the answer before any UI review, planning, or concept. For read-only tasks, put the active-mode notice only at the start of the final answer, never in progress messages. For editing tasks, announce before the first edit and omit it from the final answer.
To update antislop later: `npx antislop-ai --update`, or run `npx antislop-ai` and pick Overwrite them.
<!-- antislop:end -->
