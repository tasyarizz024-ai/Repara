# Bukti Fitur #45 — Laporan Permintaan Servis

**Uji terfokus:** `php artisan test tests/Feature/Week12ReportsTest.php`

**Hasil:** lulus. `test_joined_report_filters_dates_and_is_scoped_to_organization` memeriksa laporan gabungan service request, customer, organization, dan item; rentang tanggal mengubah hasil, filter terbalik ditolak, dan data mitra lain tidak terlihat.

**Gate penuh:** `composer test` lulus, 68 test dan 446 assertion.