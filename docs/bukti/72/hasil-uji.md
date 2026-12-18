# Bukti Fitur #72 — Data Uji 50.000 Pesanan

**Uji terfokus:** `php artisan test tests/Feature/Week12LoadTestSeederTest.php`

**Hasil:** lulus, 1 test dan 5 assertion. `LoadTestSeeder` menghasilkan 50.000 baris `service_requests` beserta 50.000 rincian jasa. Pengujian memastikan foreign key customer valid dan nomor dokumen berbeda. Seeder memakai chunk 500, key `load-test-*`, dan `insertOrIgnore` agar aman dijalankan ulang.

**Gate penuh:** `composer test` lulus, 68 test dan 446 assertion.