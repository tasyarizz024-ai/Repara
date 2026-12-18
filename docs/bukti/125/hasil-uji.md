# Bukti Fitur #125 — Masking dan Pemulihan PII

**Uji:** `Week12AiQuotaPrivacyTest::test_sensitive_values_are_masked_for_ai_and_logs_then_restored_for_the_user` memeriksa nama, email, nomor HP, dan IMEI tidak dikirim ke client atau disimpan dalam log; placeholder dipulihkan pada jawaban pengguna.

**Gate penuh:** `composer test` lulus, 65 test dan 423 assertion.