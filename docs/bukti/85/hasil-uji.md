# Bukti Fitur #85 — Taut dan Lepas Akun Sosial

**Uji:** `Week12SocialIdentityTest` memverifikasi link Google mempertahankan user login dan tercatat, identity yang dimiliki user lain tidak dapat diambil alih, unlink milik user lain ditolak, dan akun OAuth tanpa sandi tidak dapat melepas identity terakhir.

**Gate penuh:** `composer test` lulus, 62 test dan 400 assertion.