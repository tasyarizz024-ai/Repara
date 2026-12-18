# Rencana Pengujian & Pemeriksaan Kerentanan Mandiri OWASP Top 10 (Fitur #79 & #147)

## 1. Rencana Pengujian (`composer test`)
| Kelompok Uji | Cakupan | Status |
|---|---|---|
| Skema & Constraint | `SchemaConstraintsTest`, `Week11TransactionsAndSqlTest`, `Week13DatabaseAndProceduresTest`, `Week14Batch2TransactionsTest`, `Week15Batch1DatabaseTest` | Lulus |
| Autentikasi & Akses | `AuthAndSecurityTest`, `Week11AuthSecurityTest`, `Week12*Test`, `Week14Batch1AccessAndDbRolesTest` | Lulus |
| Audit, AI, & API | `AiGatewayTest`, `Week13Batch3Test`, `Week14Batch3And4Test`, `Week15Batch2AuditSecurityTest`, `Week15Batch3AiApiAndE2eTest` | Lulus |

## 2. Pemeriksaan Mandiri OWASP Top 10 (#147)
| Risiko OWASP | Temuan Awal | Perbaikan & Bukti Uji |
|---|---|---|
| A01 Broken Access Control | Rute admin/mitra wajib dicek server | Middleware `EnsurePermission` + isolasi `organization_id` (`Week14Batch1AccessAndDbRolesTest`). |
| A02 Cryptographic Failures | Kolom sensitif HP/alamat/IMEI & token | Cast `encrypted`, `Hash::make`, SHA-256 pada token & `api_keys` (`Week13Batch2Test`, `Week12RemainingFeaturesTest`). |
| A03 Injection | Kueri dinamis & AI NL-to-SQL | Daftar putih `ReportController::dynamicFilter`, `AiSafeQueryService`, dan 5 payload SQLi (`Week11AuthSecurityTest`). |
| A04 Insecure Design | Pembuat estimasi menyetujui sendiri | Trigger `trg_estimates_bu_separation_of_duty` (`Week14Batch2TransactionsTest`). |
| A05 Security Misconfiguration | Header keamanan & CSP | `SecurityHeaders` middleware (`AuthAndSecurityTest`). |
| A07 Identification & Auth | Brute force & sesi kedaluwarsa | Lockout 5 gagal 15 menit + 2FA OTP + `ExpiringDatabaseSessionHandler`. |
