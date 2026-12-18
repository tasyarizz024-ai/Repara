# Bukti Fitur #07 — Reset Kata Sandi

**Uji:** `Week12PasswordResetTest::test_reset_link_uses_a_64_character_token_stored_as_a_hash_and_resets_once` membuktikan token 64 karakter, hash di `password_reset_tokens`, reset berhasil, dan token replay ditolak. `test_expired_reset_token_is_rejected_after_thirty_minutes` membuktikan token lewat 30 menit ditolak. `test_unknown_email_receives_the_same_neutral_reset_response` mencegah enumerasi akun.

**Gate penuh:** `composer test` lulus, 68 test dan 446 assertion.