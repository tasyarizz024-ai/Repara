# Bukti Fitur #40 — Persetujuan Estimasi Atomik

**Uji terfokus:** `php artisan test tests/Feature/Week12DatabaseBatchOneTest.php`

**Hasil:** lulus, 5 test dan 36 assertion. `test_sp_setujui_estimasi_reserves_stock_and_records_status_atomically` memastikan stok tersedia ditahan, estimasi disetujui, status menjadi `menunggu_dp`, dan riwayat terbentuk. `test_sp_setujui_estimasi_rolls_back_every_change_if_final_history_insert_fails` memicu galat pada insert riwayat terakhir dan membuktikan reservasi, status, audit, serta perubahan estimasi seluruhnya dibatalkan.

**Gate penuh:** `composer test` lulus, 43 test dan 265 assertion.