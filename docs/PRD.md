# PRD — REPARA: Platform Servis Perangkat Berbasis AI

| | |
|---|---|
| Versi | 1.0 (awal minggu 10) |
| Kelompok | 2 anggota: A (Ketua), B |
| Mata kuliah | Pemrograman Basis Data, Politeknik Negeri Lampung |
| Stack | Laravel 13 (atau 12 bila PHP 8.2), MariaDB/MySQL XAMPP, Blade + Bootstrap 5 |
| Cakupan | 151 dari 170 fitur kontrak, minggu 10–16 |
| Dokumen terkait | `PROJECT_IDEA.md`, `BACKLOG.md`, `AGENTS.md` |

## 1. Ringkasan
REPARA mempertemukan pelanggan yang perangkatnya rusak dengan mitra servis. Pelanggan berkonsultasi dengan AI, memilih mitra, mengajukan servis, menyetujui estimasi, memantau pengerjaan, membayar, dan memperoleh garansi. Mitra mengelola pesanan, teknisi, stok, transaksi, dan laporan. Admin memverifikasi mitra, mengawasi sistem, dan mengevaluasi AI.

Tujuan akademik: membuktikan penguasaan basis data tingkat lanjut (skema ternormalisasi, transaksi atomik, procedure, trigger, event, view, indeks dan EXPLAIN, backup dan pemulihan titik waktu, konkurensi, hak akses berlapis) pada web yang realistis.

## 2. Tujuan dan ukuran keberhasilan
| Tujuan | Ukuran |
|---|---|
| Memenuhi kontrak | 10 aturan di tab Ringkasan perencana kontrak berwarna hijau; 151 item BACKLOG tercentang. |
| Data benar walau aplikasi salah | Uji konkurensi stok lulus; trigger menolak stok negatif dan status ilegal. |
| Cepat pada data besar | Daftar pesanan pada 50.000 baris di bawah 300 ms setelah indeks (bukti EXPLAIN sebelum/sesudah). |
| Aman | Lulus pemeriksaan mandiri OWASP Top 10; akses lintas mitra gagal pada uji silang. |
| Bisa dipulihkan | Restore penuh dan pemulihan ke menit tertentu didemonstrasikan. |
| AI bertanggung jawab | Semua pemanggilan tercatat, tersamarkan, berkuota, dan skor evaluasinya tersimpan. |

## 3. Peran dan hak akses
Pengguna melihat tiga peran utama. Teknisi adalah sub-peran Mitra Usaha lewat hierarki `roles.parent_id` (fitur #17).

| Izin (contoh) | Pelanggan | Mitra Teknisi | Mitra Pemilik | Admin |
|---|---|---|---|---|
| Kelola perangkat sendiri | ✓ | | | |
| Konsultasi AI | ✓ | | | ✓ (lihat/evaluasi) |
| Ajukan servis, setujui estimasi sendiri | ✓ | | | |
| Terima/tolak pesanan, diagnosis, buat estimasi | | ✓ | ✓ | |
| Setujui estimasi di atas ambang | | | ✓ | |
| Kelola layanan, harga, teknisi, stok | | stok: ✓ | ✓ | |
| Lihat laporan mitra | | tugas sendiri | ✓ | ✓ (semua) |
| Verifikasi mitra, kelola kategori, AI, audit | | | | ✓ |
| Ubah hak akses (butuh persetujuan orang kedua) | | | | ✓ |

Aturan: pembuat estimasi tidak boleh menyetujui estimasi yang sama (#92). Data mitra dipisah per `organization_id` (#90). Teknisi hanya melihat pesanan yang ditugaskan (#18).

## 4. Lingkup
**Dalam lingkup:** servis HP, laptop, PC, printer; mitra terverifikasi; estimasi oleh mitra; pembayaran simulasi; AI sebagai rekomendasi awal.
**Di luar lingkup:** kurir/pelacakan perangkat, payment gateway sungguhan, aplikasi seluler, chat langsung, 19 fitur yang dilewati.

## 5. Alur dan status pesanan
```
diajukan ──► diterima ──► diperiksa ──► [estimasi > ambang] menunggu_approval_pemilik
   │                          │                        │
   ▼                          ▼                        ▼
ditolak_mitra        menunggu_persetujuan_pelanggan ◄──┘
                              │            │
                              ▼            ▼
                       menunggu_dp   ditolak_pelanggan
                       │        │
          DP berhasil ─┘        └─ DP kedaluwarsa/gagal ► stok dilepas, kembali ke menunggu_persetujuan_pelanggan
                       ▼
                  dikerjakan ──► selesai ──► menunggu_pelunasan ──► lunas_diserahkan
(batal dapat terjadi sebelum dikerjakan; setelah itu hanya lewat prosedur khusus yang membalik stok)
```
**Keputusan desain:** setelah pelanggan menyetujui estimasi, ia membayar **DP 30%**. Suku cadang ditahan 30 menit (#101). Pelunasan dilakukan setelah pekerjaan selesai. Perpindahan status hanya sah menurut tabel `status_transitions` dan dijaga trigger (#37, #66). Setiap perpindahan menulis `service_status_history`.

## 6. Kebutuhan fungsional per modul
Angka `#nn` merujuk ke nomor fitur kontrak; rinciannya ada di `BACKLOG.md`.

### 6.1 Login dan autentikasi (tab 3)
Pendaftaran dan verifikasi email (#01, #89); hash sandi (#02); login email/username dengan pesan galat netral (#03); kebijakan sandi (#04); penguncian setelah 5 gagal selama 15 menit (#05); riwayat login (#06); lupa sandi dengan token sekali pakai (#07); ganti sandi (#08); sesi di tabel dan keluar dari semua perangkat (#09); verifikasi dua langkah (#10); nonaktifkan akun dengan alasan (#11); bukti ketahanan SQL injection (#12); login Google dan penautan akun sosial, penggabungan akun saat email sudah ada (#82, #83, #85, #86).

### 6.2 Hak akses (tab 4)
Tabel peran dan izin (#13), penetapan peran (#14), menu dan tombol menurut izin (#15), pemeriksaan di server (#16), peran bertingkat (#17), pembatasan data per organisasi/penugasan (#18), akun database berlapis (#19), matriks hak akses dan ujinya (#20), hak sementara (#21), persetujuan perubahan hak (#22), multi organisasi (#90), pemisahan tugas (#92).

### 6.3 Data induk dan skema (tab 5)
ERD dan kamus data (#23, #24), migrasi bernomor (#25), FK beralasan (#26), constraint (#27), normalisasi 3NF (#28), tabel acuan (#29), CRUD data induk (#30), soft delete (#31), riwayat versi harga/layanan (#32), impor CSV suku cadang (#33), kategori bertingkat dengan CTE rekursif (#94), ekspor CSV/JSON (#96).

### 6.4 Transaksi dan proses bisnis (tab 6)
Pesanan kepala-rincian (#34), nomor dokumen otomatis `RPR-YYYYMM-0001` tanpa bentrok (#35), mutasi stok (#36), alur status (#37), persetujuan bertingkat menurut nilai (#38), pembatalan membalik stok (#39), proses atomik (#40), idempotensi (#41), lampiran foto (#42), tenggat dan pengingat (#43), penutupan periode (#44), cetak bukti servis (#97), pembayaran simulasi dengan webhook (#98), retur sebagian (#99), penahanan stok (#101).

### 6.5 Laporan dan analitik (tab 7)
Laporan gabungan tiga tabel dengan filter tanggal (#45), rekap dan peringkat (#46), dashboard dari view (#47), perbandingan periode (#48), tabel silang kerusakan × bulan (#49), tabel ringkasan terjadwal (#50), filter dinamis aman (#51), ekspor (#52), laporan menurut peran (#53), grafik interaktif (#103), laporan mingguan lewat email (#104), fungsi jendela (#106).

### 6.6 Audit dan kepatuhan (tab 8)
Tabel audit nilai lama/baru (#54), trigger audit (#55), log aktivitas (#56), log galat (#57), log append-only (#58), laporan audit (#59), deteksi aktivitas mencurigakan (#60), jejak persetujuan (#62), notifikasi keamanan (#108), rantai hash (#109), riwayat satu pesanan (#110).

### 6.7 Logika di dalam database (tab 9)
Lihat bagian 7.

### 6.8 Kinerja, pemulihan, dan mutu (tab 10)
Data uji 50.000+ baris (#72), EXPLAIN dan indeks (#73), pantau slow query (#74), backup dan restore (#75), PITR dengan binlog (#76), uji konkurensi (#77), uji beban (#78), rencana uji (#79), dokumentasi arsitektur dan panduan pasang (#80), rencana pemulihan bencana (#81), cache hasil kueri berat (#115), halaman status (#117).

### 6.9 Integrasi AI (tab 11)
Lihat bagian 9.

### 6.10 Layanan dan API (tab 12)
Lihat bagian 10. Ditambah: surel lewat antrean (#133), geocoding alamat mitra dengan Nominatim dan cache (#134), antrean pekerjaan (#136), rate limit (#137), uji kontrak (#138).

### 6.11 Keamanan (tab 13)
CSRF (#140), XSS dan CSP (#141), query berparameter (#142), enkripsi kolom pribadi (#143), unggah aman (#144), header dan cookie aman (#145), rahasia di luar kode (#146), pemeriksaan kerentanan (#147), persetujuan privasi dan hak hapus (#148), masking (#149).

### 6.12 Pengalaman pengguna (tab 14)
Notifikasi dalam aplikasi (#151) dan preferensinya (#152), full-text search layanan dan basis pengetahuan (#153), filter dan paginasi di server (#154), manajemen foto berversi dan kuota (#155), ekspor data pribadi (#156), responsif dan aksesibel (#157), komentar dengan mention pada pesanan (#159), aktivitas terbaru (#160).

### 6.13 Operasional (tab 15)
Skrip pasang sekali jalan (#161), lingkungan dev/test/prod (#162), uji procedure (#163), uji alur web (#164), satu perintah uji (#165), Git dengan rilis dan changelog (#166), pemantauan galat (#167), panduan pengguna per peran (#168), demo yang dilatih (#170).

## 7. Logika di dalam database
| Jenis | Nama | Tujuan (fitur) |
|---|---|---|
| Function | `fn_hitung_biaya(request_id)` | Jumlah jasa + suku cadang − diskon bawaan (#63) |
| Function | `fn_next_doc_number(org_id, jenis)` | Nomor dokumen unik berurutan memakai `document_sequences` + `FOR UPDATE` (#35) |
| Function | `fn_valid_imei(imei)`, `fn_valid_phone(no)` | Dipakai CHECK dan procedure (#70) |
| Procedure | `sp_ajukan_servis` | Validasi perangkat, nomor dokumen, kepala + rincian, status awal (#64) |
| Procedure | `sp_buat_estimasi` | Hitung biaya, tentukan perlu approval pemilik dari `approval_rules` (#38, #64) |
| Procedure | `sp_setujui_estimasi` | Atomik: kunci stok, tahan suku cadang, ubah status, riwayat, audit; savepoint per item (#40, #112) |
| Procedure | `sp_catat_pembayaran` | Dipanggil handler webhook; ubah status pembayaran dan pesanan (#98) |
| Procedure | `sp_batalkan_servis`, `sp_retur_servis` | Membalik stok dan dana; tidak bisa dua kali (#39, #99) |
| Procedure | `sp_hitung_biaya_penitipan` | Kursor atas pesanan selesai > 14 hari (#69) |
| Procedure | `sp_tutup_periode` | Menutup `accounting_periods` (#44) |
| Parameter | Semua procedure | `OUT p_kode`, `OUT p_pesan`; galat dengan `SIGNAL` (#65) |
| Trigger | `trg_spare_parts_bu_cek_stok` | Tolak stok negatif (#66) |
| Trigger | `trg_service_requests_bu_cek_status` | Tolak perpindahan status tidak sah (#66, #37) |
| Trigger | `trg_service_request_items_a*_total` | Hitung ulang total pesanan otomatis (#67) |
| Trigger | `trg_*_aa_audit` | Tulis `audit_logs` pada pesanan, pembayaran, suku cadang, pengguna (#55) |
| Trigger | `trg_*_bu_periode_terkunci` | Tolak ubah data periode tertutup (#44) |
| Event | `ev_rekap_harian` (00:05) | Isi `summary_daily_revenue` (#68, #50) |
| Event | `ev_lepas_penahanan_stok` (tiap menit) | Lepas stok ditahan yang kedaluwarsa (#101) |
| Event | `ev_kedaluwarsa_pembayaran` | Tandai pembayaran menunggu yang lewat batas (#98) |
| View | `v_partner_orders`, `v_customer_orders` | Pembatasan kolom dan baris per peran (#111) |
| View | `v_dashboard_admin`, `v_revenue_monthly` | Dashboard dan laporan (#47) |
| View | `v_ai_orders_summary`, `v_ai_failure_stats` | Satu-satunya sumber baca untuk pertanyaan AI (#120) |
| View | `v_service_timeline` | Riwayat satu pesanan (#110) |
| Akun DB | `repara_app`, `repara_report`, `repara_audit` | Hak minimum; audit hanya INSERT (#19, #58) |

## 8. Model data
Perkiraan 65 tabel, dikelompokkan. Kunci utama `id`; semua tabel mitra memakai `organization_id`. Skema final dan alasan FK ada di `docs/DATA_DICTIONARY.md` dan ERD di `docs/ERD.png` (dibuat minggu 10).

- **Identitas dan akses:** `users`, `organizations`, `roles` (`parent_id`), `permissions`, `role_permissions`, `user_roles` (`valid_until`), `login_histories`, `sessions`, `password_reset_tokens`, `email_verification_tokens`, `two_factor_codes`, `social_identities`, `api_keys`, `permission_change_requests`.
- **Data induk:** `device_categories` (`parent_id`), `brands`, `device_models`, `devices`, `problem_types`, `service_categories`, `services`, `technicians`, `service_statuses`, `status_transitions`, `master_versions`, `import_batches`, `import_errors`, `external_api_cache`.
- **Transaksi:** `service_requests`, `service_request_items`, `service_diagnoses`, `estimates`, `estimate_approvals`, `approval_rules`, `spare_parts`, `stock_movements`, `stock_reservations`, `payments`, `payment_webhooks`, `service_returns`, `service_return_items`, `warranties`, `reviews`, `service_status_history`, `attachments`, `attachment_versions`, `document_sequences`, `accounting_periods`, `idempotency_keys`.
- **Komunikasi:** `notifications`, `notification_preferences`, `comments`, `email_outbox`.
- **Audit:** `audit_logs` (`prev_hash`, `row_hash`), `activity_logs`, `error_logs`, `security_alerts`.
- **AI:** `ai_call_logs`, `ai_consultations`, `ai_knowledge_base` (FULLTEXT), `ai_feedback`, `ai_user_quotas`, `ai_tools`, `ai_eval_cases`, `ai_eval_runs`, `ai_pending_actions`.
- **API dan operasi:** `webhook_endpoints`, `webhook_deliveries`, `jobs`, `failed_jobs`, `query_cache`, `summary_daily_revenue`.

Aturan data: `DECIMAL(14,2)` untuk uang; `ON DELETE RESTRICT` untuk data transaksi, `CASCADE` hanya untuk data turunan murni (mis. `service_request_items`); soft delete (`deleted_at`) pada data induk (#31); `UNIQUE` pada email, nomor dokumen, `(provider, provider_user_id)`, `idempotency_key`.

### Isian "Rancangan Web" untuk aplikasi perencana kontrak
**Halaman (minimal 12):**
| Nama | Fungsi | Peran |
|---|---|---|
| Beranda dan katalog layanan | Pencarian layanan dan mitra | Publik |
| Detail mitra | Profil, layanan, harga, ulasan, peta | Publik |
| Login, daftar, 2FA, lupa sandi | Autentikasi dan pemulihan akun | Publik |
| Dashboard pelanggan | Ringkasan pesanan, garansi, notifikasi | Pelanggan |
| Perangkat saya | Daftar dan ubah perangkat, unggah foto | Pelanggan |
| Konsultasi AI | Percakapan gejala dan saran awal | Pelanggan |
| Buat permintaan servis | Pilih mitra, keluhan, foto | Pelanggan |
| Detail pesanan | Status, estimasi, persetujuan, komentar, bayar | Pelanggan, Mitra |
| Riwayat, garansi, ulasan | Riwayat transaksi dan penilaian | Pelanggan |
| Dashboard mitra | Pesanan masuk, grafik pendapatan | Mitra |
| Pesanan mitra dan diagnosis | Terima/tolak, diagnosis, estimasi | Mitra |
| Layanan dan harga | Kelola layanan dan versi harga | Pemilik |
| Teknisi dan penugasan | Kelola teknisi dan hak sementara | Pemilik |
| Inventaris suku cadang | Stok, mutasi, impor CSV | Mitra |
| Laporan mitra | Laporan, tabel silang, ekspor | Pemilik |
| Dashboard admin | Statistik platform, status sistem | Admin |
| Verifikasi mitra dan pengguna | Verifikasi, nonaktifkan, hak akses | Admin |
| Audit dan keamanan | Telusur audit, peringatan, verifikasi hash | Admin |
| Pengaturan AI | Basis pengetahuan, evaluasi, kuota | Admin |
| Dokumentasi API dan kunci API | Contoh pemanggilan, kelola kunci | Semua peran |

**Tabel inti (minimal 14):**
| Nama | Deskripsi | Kolom utama |
|---|---|---|
| users | Akun semua peran | id, organization_id, name, email, password, status, failed_attempts, locked_until |
| organizations | Mitra usaha | id, name, address, status_verifikasi, verified_at |
| roles / user_roles | Peran bertingkat dan penetapannya | role_id, parent_id, user_id, valid_until |
| devices | Perangkat pelanggan | id, user_id, model_id, serial, imei (terenkripsi) |
| device_categories | Kategori bertingkat | id, parent_id, name |
| services | Layanan dan harga mitra | id, organization_id, problem_type_id, name, price |
| service_requests | Kepala pesanan | id, doc_no, customer_id, organization_id, device_id, status, total |
| service_request_items | Rincian layanan dan suku cadang | request_id, service_id, part_id, qty, price |
| service_diagnoses | Hasil pemeriksaan | request_id, technician_id, findings |
| estimates / estimate_approvals | Estimasi dan persetujuan | amount, status, approved_by, reason |
| spare_parts / stock_movements | Stok dan mutasinya | part_id, qty_change, type, ref_id |
| payments | Pembayaran DP dan pelunasan | request_id, type, amount, status, provider_ref |
| warranties / reviews | Garansi dan ulasan | request_id, valid_until, rating, comment |
| audit_logs | Jejak perubahan berantai hash | actor_id, table, row_id, old, new, prev_hash, row_hash |
| ai_call_logs | Catatan pemanggilan AI | user_id, prompt, response, tokens, cost, status |

## 9. Integrasi AI
Empat kemampuan dari draf awal dipetakan ke kontrak:

| Kemampuan | Perilaku | Fitur |
|---|---|---|
| Troubleshooting Assistant | Menjawab gejala dengan konteks perangkat dan riwayat milik pelanggan; bukan diagnosis final | #118, #119, #124, #125 |
| Klasifikasi kerusakan | AI mengusulkan kategori; teknisi mengoreksi; koreksi disimpan untuk evaluasi | #122 |
| Rekomendasi mitra | Peringkat berdasar kategori kerusakan, lokasi, rating, ketersediaan; AI menjelaskan alasannya | #128 (fungsi `cari_mitra`) |
| Analisis laporan | Pertanyaan bahasa sehari-hari menjadi `SELECT` aman pada view; AI merangkum hasilnya | #120, #121 |

Kontrol keamanan: kuota harian per pengguna (#124); penyamaran nama, nomor HP, IMEI sebelum kirim (#125); keluaran yang mengubah data menunggu persetujuan manusia (#126); evaluasi 30–40 pertanyaan acuan tiap perubahan prompt dengan skor tersimpan (#127); fungsi terdaftar saja (#128).
Tidak dikerjakan: pencarian semantik dengan vektor (#123).

## 10. API
Basis `/api/v1`, autentikasi kunci API di header `X-Api-Key` (hanya hash tersimpan, tampil sekali; #130).
- `GET /devices`, `GET /service-requests`, `POST /service-requests`, `GET /service-requests/{id}` (#129)
- Kode status benar: 200, 201, 401, 403, 404, 422, 429 (#137 batas 60 permintaan per menit per kunci)
- `/api/v2` mengubah format estimasi (rincian per item) tanpa merusak v1 (#139)
- Webhook keluar `service_request.status_changed` dan `payment.updated`, tanda tangan HMAC-SHA256, tiga kali percobaan ulang (#132)
- Halaman dokumentasi `/docs/api` dengan contoh `curl` (#131); uji kontrak otomatis (#138)

## 11. Kebutuhan non-fungsional
- **Kinerja:** daftar pesanan terpaginasi di database (#154); indeks komposit `(organization_id, status, created_at)`; hasil kueri berat disimpan di `query_cache` (#115).
- **Keamanan:** bagian 5 AGENTS.md; header dan cookie aman (#145); tanpa rahasia di repositori (#146).
- **Ketersediaan data:** backup harian, restore teruji, PITR (#75, #76), rencana pemulihan bencana (#81).
- **Aksesibilitas dan responsif:** dapat dipakai di ponsel dan dengan papan ketik; kontras cukup (#157).
- **Privasi:** persetujuan kebijakan privasi, ekspor dan permintaan hapus data (#148, #156).
- **Kompatibilitas XAMPP:** memakai MariaDB; tidak memakai tipe VECTOR atau fungsi khusus MySQL 8. Verifikasi `SELECT VERSION()` di awal minggu 10.

## 12. Roadmap mingguan (isi tab Timeline)
Tanggal Senin minggu 10 diisi tim. Tombol "Buat kerangka dari fitur kompleks" di aplikasi perencana akan membuat kegiatan untuk fitur 3 poin tiap minggu; salin target, risiko, dan bukti di bawah.

| Minggu | Poin | Target | Risiko dan mitigasi | Bukti demonstrasi |
|---|---|---|---|---|
| 10 | 37 | ERD final dan migrasi dari nol; akun, login, peran, dan keamanan dasar berjalan; pemanggilan AI tercatat | Skema berubah terus; bekukan ERD akhir minggu dan perubahan lewat migrasi baru | ERD, kamus data, `migrate:fresh` sukses, uji email unik, uji CSRF/XSS |
| 11 | 51 | Pelanggan dapat mendaftar, login Google, mengajukan servis; CRUD data induk, stok, log, notifikasi | Login Google rumit; siapkan simulasi alur OAuth yang sama | Rekaman alur ajukan servis, uji penguncian akun, uji izin server |
| 12 | 62 | Transaksi atomik, laporan dasar, procedure dan function awal, 50.000 data uji, kuota AI | Beban terberat; pasangkan A dan B pada `sp_setujui_estimasi` | Uji rollback saat gagal, laporan dengan filter, hasil seed 50.000 baris |
| 13 | 65 | Persetujuan bertingkat, pembatalan membalik stok, trigger, asisten AI, REST API, EXPLAIN dan indeks | Biaya atau gangguan layanan LLM; pakai `FakeAiClient` dan batasi kuota | EXPLAIN sebelum/sesudah, tangkapan asisten AI, uji API dengan kode status |
| 14 | 61 | Akun DB berlapis, hak sementara, enkripsi kolom, penyamaran data, retur, versi API, impor/ekspor | GRANT salah membuat aplikasi gagal; uji di database `repara_test` dulu | Matriks hak akses diuji positif dan negatif, uji silang antarmitra |
| 15 | 56 | Audit lanjutan, rantai hash, event terjadwal, evaluasi AI, uji otomatis, penutupan periode, uji beban | Uji otomatis terlambat; mulai menulis uji sejak minggu 10 | Laporan `composer test`, skor evaluasi AI, hasil uji beban |
| 16 | 19 | Backup, restore, PITR, dokumentasi, panduan, demo dilatih penuh | Pemulihan gagal saat demo; latihan dua kali dan simpan rekaman cadangan | Restore ke `repara_restore`, PITR sebelum DELETE, demo skenario penuh |

## 13. Pembagian kerja
| | A (Ketua) | B |
|---|---|---|
| Fokus | Keamanan, hak akses, audit, logika database, kinerja | Data induk, transaksi, laporan, AI, API, UX, operasional |
| Fitur / poin | 73 fitur / 168 poin (28 kompleks) | 78 fitur / 183 poin (36 kompleks) |
| Syarat kontrak | ≥ 35% beban dan ≥ 1 fitur kompleks | sama |

Fitur lintas modul (mis. `sp_setujui_estimasi` dengan pesanan dan stok) dikerjakan berpasangan. Setiap PR ditinjau anggota lain.

## 14. Risiko dan asumsi
| Risiko | Dampak | Mitigasi |
|---|---|---|
| Vibe coding menghasilkan kode yang tampak benar tetapi salah | Bug stok dan keamanan | Uji penerimaan di BACKLOG, review silang, jangan menggabungkan tanpa uji hijau |
| Perbedaan MariaDB XAMPP dan MySQL 8 | Sintaks gagal | Cek versi minggu 10; hindari fitur khusus MySQL 8 |
| `event_scheduler` dan binlog belum aktif | Fitur #68, #76 gagal | Ubah `my.ini` di minggu 10 (AGENTS.md bagian 3) |
| Biaya dan kuota LLM | Demo terhenti | Gateway dengan kuota, `FakeAiClient`, hasil cache untuk demo |
| Beban minggu 13 (65 poin) | Terlambat | Mulai fitur minggu 13 yang rentangnya sudah terbuka sejak minggu 12 |
| 19 fitur dilewati sebenarnya dibutuhkan | Kontrak melanggar 85% | Tidak ada yang menjadi prasyarat; jangan tambah tanpa mengurangi yang lain |

**Asumsi:** Laravel 13 atau 12 sesuai versi PHP XAMPP; pembayaran simulasi; satu mata uang (rupiah); dosen tidak mewajibkan bahasa tertentu; tanggal mulai diisi tim.

## 15. Kriteria penerimaan global
1. `php artisan migrate:fresh --seed` dan `composer test` hijau di komputer bersih mengikuti panduan pasang.
2. 10 aturan di aplikasi perencana kontrak hijau dan PDF kontrak tercetak tanpa tanda DRAF.
3. Skenario demo di `PROJECT_IDEA.md` berjalan penuh tanpa intervensi manual.
4. Setiap fitur BACKLOG punya bukti di `docs/bukti/`.
