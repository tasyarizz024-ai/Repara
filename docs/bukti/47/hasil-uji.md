# Bukti Fitur #47 — Dashboard dari View

**Uji terfokus:** `php artisan test tests/Feature/Week12ReportsTest.php`

**Hasil:** lulus. Endpoint dashboard membaca `v_service_request_recaps` dan `v_service_request_rankings`; setelah status dan total pesanan berubah, jumlah kelompok dan total ranking mencerminkan data baru.

**Gate penuh:** `composer test` lulus, 67 test dan 441 assertion.