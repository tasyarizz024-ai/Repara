# Bukti Fitur #09 — Sesi dan Logout Semua Perangkat

**Uji:** `Week12SessionManagementTest` memastikan handler database menulis `expires_at`, tidak memulihkan payload sesi kedaluwarsa, menghapus hanya sesi pengguna yang meminta logout semua perangkat, mempertahankan sesi pengguna lain, merotasi `remember_token`, dan menolak akses guest.

**Gate penuh:** `composer test` lulus, 62 test dan 400 assertion.