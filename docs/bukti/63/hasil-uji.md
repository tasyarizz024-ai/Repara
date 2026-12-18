# Bukti Fitur #63 — Function Hitung Biaya

**Uji terfokus:** `php artisan test tests/Feature/Week12DatabaseBatchOneTest.php`

**Hasil:** lulus, 5 test dan 36 assertion. `test_fn_hitung_biaya_totals_services_parts_and_latest_discount` memeriksa lima kondisi: jasa, suku cadang, kombinasi dengan diskon, diskon melebihi subtotal, dan diskon kosong.

**Gate penuh:** `composer test` lulus, 65 test dan 423 assertion. Function juga dipanggil oleh `sp_setujui_estimasi`.