# Bukti Fitur #32 — Versi Layanan

**Uji terfokus:** `php artisan test tests/Feature/Week12ServiceVersionsTest.php`

**Hasil:** lulus, 3 test dan 15 assertion. Tiga perubahan harga menghasilkan tiga snapshot sebelum perubahan, endpoint admin menampilkan ketiganya, restore mengembalikan harga versi pertama dan menyimpan snapshot tambahan. Akses customer ditolak; versi layanan lain tidak dapat dipakai untuk restore.

**Gate penuh:** `composer test` lulus, 62 test dan 400 assertion.