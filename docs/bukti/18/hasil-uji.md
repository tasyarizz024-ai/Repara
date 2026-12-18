# Bukti Fitur #18 — Pembatasan Data Organisasi dan Penugasan

**Uji terfokus:** `php artisan test tests/Feature/Week12OrganizationDataScopeTest.php`

**Hasil:** lulus, 3 test dan 25 assertion. Customer hanya melihat permintaannya sendiri; mitra owner melihat permintaan dalam organisasinya; teknisi hanya melihat permintaan yang ditugaskan. Dua teknisi dapat ditugaskan pada permintaan yang sama. Detail lintas organisasi/pelanggan ditolak; trigger menolak assignment lintas organisasi dan teknisi tanpa organisasi.

**Gate penuh:** `composer test` lulus, 65 test dan 423 assertion.