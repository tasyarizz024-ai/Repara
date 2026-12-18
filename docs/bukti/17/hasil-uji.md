# Bukti Fitur #17 — Pewarisan Izin Peran

**Uji terfokus:** `php artisan test tests/Feature/Week12DatabaseBatchOneTest.php`

**Hasil:** lulus, 5 test dan 36 assertion. `test_recursive_category_tree_rejects_cycles_and_owner_inherits_child_permissions` membuktikan peran pemilik yang menunjuk teknisi melalui `parent_id` memperoleh izin teknisi, perubahan izin turunan langsung berlaku, pengguna pelanggan tidak memperoleh izin tersebut, dan siklus hierarki ditolak.

**Gate penuh:** `composer test` lulus, 68 test dan 446 assertion.