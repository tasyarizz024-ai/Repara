# Kamus Data REPARA — Draf Minggu 10 (Fitur #24 & #26)

Keterangan umum:
- Semua `id` bertipe `BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY`.
- Kolom uang memakai `DECIMAL(14,2)`.
- Data induk memakai soft delete (`deleted_at TIMESTAMP NULL`).

## 1. `organizations`
| Kolom | Tipe | Null | Constraint / Default | Keterangan |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | `PK, AUTO_INCREMENT` | Identitas organisasi mitra |
| `name` | `VARCHAR(150)` | NO | | Nama usaha mitra |
| `slug` | `VARCHAR(160)` | NO | `UNIQUE` | Pengenal URL |
| `address` | `TEXT` | NO | | Alamat lengkap mitra |
| `phone` | `TEXT` | YES | | Nomor telepon mitra (terenkripsi aplikasi) |
| `latitude` | `DECIMAL(10,7)` | YES | | Koordinat lintang (Nominatim) |
| `longitude` | `DECIMAL(10,7)` | YES | | Koordinat bujur (Nominatim) |
| `verification_status` | `VARCHAR(30)` | NO | `DEFAULT 'pending'`, `CHECK IN ('pending','verified','rejected','suspended')` | Status verifikasi admin |
| `verified_at` | `TIMESTAMP` | YES | | Waktu diverifikasi |
| `created_at` / `updated_at` | `TIMESTAMP` | YES | | Jejak waktu |
| `deleted_at` | `TIMESTAMP` | YES | | Soft delete |

## 2. `users`
| Kolom | Tipe | Null | Constraint / Default | Keterangan |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | `PK, AUTO_INCREMENT` | Identitas pengguna |
| `organization_id` | `BIGINT UNSIGNED` | YES | `FK -> organizations.id (ON DELETE RESTRICT, ON UPDATE CASCADE)` | NULL untuk pelanggan/admin, terisi untuk mitra |
| `name` | `VARCHAR(120)` | NO | | Nama tampilan |
| `username` | `VARCHAR(60)` | YES | `UNIQUE` | Nama pengguna untuk login |
| `email` | `VARCHAR(150)` | NO | `UNIQUE` | Email unik |
| `email_verified_at` | `TIMESTAMP` | YES | | Waktu verifikasi email |
| `password` | `VARCHAR(255)` | YES | | Hash sandi (boleh NULL untuk akun OAuth) |
| `phone` | `TEXT` | YES | | Nomor HP (terenkripsi aplikasi) |
| `status` | `VARCHAR(30)` | NO | `DEFAULT 'active'`, `CHECK IN ('active','inactive','locked')` | Status akun |
| `deactivation_reason` | `VARCHAR(255)` | YES | | Alasan penonaktifan (#11) |
| `deactivated_by` | `BIGINT UNSIGNED` | YES | `FK -> users.id (ON DELETE SET NULL, ON UPDATE CASCADE)` | Admin yang menonaktifkan |
| `deactivated_at` | `TIMESTAMP` | YES | | Waktu penonaktifan |
| `failed_attempts` | `TINYINT UNSIGNED` | NO | `DEFAULT 0` | Penghitung gagal login (#05) |
| `locked_until` | `TIMESTAMP` | YES | | Batas penguncian sementara (#05) |
| `remember_token` | `VARCHAR(100)` | YES | | Token ingat saya |
| `created_at` / `updated_at` / `deleted_at` | `TIMESTAMP` | YES | | Jejak waktu & soft delete |

## 3. `roles`
| Kolom | Tipe | Null | Constraint / Default | Keterangan |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | `PK, AUTO_INCREMENT` | Identitas peran |
| `parent_id` | `BIGINT UNSIGNED` | YES | `FK -> roles.id (ON DELETE RESTRICT, ON UPDATE CASCADE)` | Hierarki peran (#17) |
| `name` | `VARCHAR(60)` | NO | `UNIQUE` | Kode peran (`customer`, `partner_technician`, `partner_owner`, `admin`) |
| `display_name` | `VARCHAR(100)` | NO | | Nama tampilan peran |
| `description` | `VARCHAR(255)` | YES | | Penjelasan peran |
| `created_at` / `updated_at` | `TIMESTAMP` | YES | | Jejak waktu |

## 4. `permissions`
| Kolom | Tipe | Null | Constraint / Default | Keterangan |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | `PK, AUTO_INCREMENT` | Identitas izin |
| `name` | `VARCHAR(100)` | NO | `UNIQUE` | Kode izin (mis. `orders.approve_estimate`) |
| `module` | `VARCHAR(60)` | NO | | Pengelompokan modul |
| `description` | `VARCHAR(255)` | YES | | Penjelasan izin |
| `created_at` / `updated_at` | `TIMESTAMP` | YES | | Jejak waktu |

## 5. `role_permissions`
| Kolom | Tipe | Null | Constraint / Default | Keterangan |
|---|---|---|---|---|
| `role_id` | `BIGINT UNSIGNED` | NO | `PK, FK -> roles.id (ON DELETE CASCADE, ON UPDATE CASCADE)` | Referensi peran |
| `permission_id` | `BIGINT UNSIGNED` | NO | `PK, FK -> permissions.id (ON DELETE CASCADE, ON UPDATE CASCADE)` | Referensi izin |
| `created_at` | `TIMESTAMP` | YES | | Waktu penetapan |

## 6. `user_roles`
| Kolom | Tipe | Null | Constraint / Default | Keterangan |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | `PK, AUTO_INCREMENT` | Identitas penetapan |
| `user_id` | `BIGINT UNSIGNED` | NO | `FK -> users.id (ON DELETE CASCADE, ON UPDATE CASCADE)` | Pengguna |
| `role_id` | `BIGINT UNSIGNED` | NO | `FK -> roles.id (ON DELETE RESTRICT, ON UPDATE CASCADE)` | Peran |
| `assigned_by` | `BIGINT UNSIGNED` | YES | `FK -> users.id (ON DELETE SET NULL, ON UPDATE CASCADE)` | Pemberi peran |
| `valid_until` | `TIMESTAMP` | YES | | Batas waktu hak sementara (#21) |
| `created_at` / `updated_at` | `TIMESTAMP` | YES | `UNIQUE(user_id, role_id)` | Mencegah duplikasi peran sama pada satu pengguna |

## 7. `device_categories`
| Kolom | Tipe | Null | Constraint / Default | Keterangan |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | `PK, AUTO_INCREMENT` | Identitas kategori |
| `parent_id` | `BIGINT UNSIGNED` | YES | `FK -> device_categories.id (ON DELETE RESTRICT, ON UPDATE CASCADE)` | Kategori bertingkat (#94) |
| `name` | `VARCHAR(100)` | NO | | Nama kategori (HP, Laptop, PC, Printer) |
| `slug` | `VARCHAR(120)` | NO | `UNIQUE` | Pengenal URL |
| `created_at` / `updated_at` / `deleted_at` | `TIMESTAMP` | YES | | Jejak waktu & soft delete |

## 8. `brands`
| Kolom | Tipe | Null | Constraint / Default | Keterangan |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | `PK, AUTO_INCREMENT` | Identitas merek |
| `name` | `VARCHAR(100)` | NO | `UNIQUE` | Nama merek |
| `slug` | `VARCHAR(120)` | NO | `UNIQUE` | Pengenal URL |
| `created_at` / `updated_at` / `deleted_at` | `TIMESTAMP` | YES | | Jejak waktu & soft delete |

## 9. `device_models`
| Kolom | Tipe | Null | Constraint / Default | Keterangan |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | `PK, AUTO_INCREMENT` | Identitas model perangkat |
| `category_id` | `BIGINT UNSIGNED` | NO | `FK -> device_categories.id (ON DELETE RESTRICT, ON UPDATE CASCADE)` | Kategori perangkat |
| `brand_id` | `BIGINT UNSIGNED` | NO | `FK -> brands.id (ON DELETE RESTRICT, ON UPDATE CASCADE)` | Merek perangkat |
| `name` | `VARCHAR(120)` | NO | `UNIQUE(brand_id, name)` | Nama model |
| `model_code` | `VARCHAR(80)` | YES | | Kode pabrikan |
| `release_year` | `SMALLINT UNSIGNED` | YES | `CHECK (release_year BETWEEN 1990 AND 2100)` | Tahun rilis |
| `created_at` / `updated_at` / `deleted_at` | `TIMESTAMP` | YES | | Jejak waktu & soft delete |

## 10. `devices`
| Kolom | Tipe | Null | Constraint / Default | Keterangan |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | `PK, AUTO_INCREMENT` | Identitas perangkat pelanggan |
| `user_id` | `BIGINT UNSIGNED` | NO | `FK -> users.id (ON DELETE RESTRICT, ON UPDATE CASCADE)` | Pemilik perangkat |
| `model_id` | `BIGINT UNSIGNED` | NO | `FK -> device_models.id (ON DELETE RESTRICT, ON UPDATE CASCADE)` | Model perangkat |
| `serial_number` | `VARCHAR(120)` | YES | | Nomor seri perangkat |
| `imei_encrypted` | `TEXT` | YES | | IMEI terenkripsi di aplikasi (#143) |
| `imei_hash` | `CHAR(64)` | YES | `INDEX` | Hash SHA-256 untuk pencarian tanpa membuka enkripsi |
| `nickname` | `VARCHAR(100)` | YES | | Nama panggilan perangkat milik pelanggan |
| `notes` | `TEXT` | YES | | Catatan kondisi |
| `created_at` / `updated_at` / `deleted_at` | `TIMESTAMP` | YES | | Jejak waktu & soft delete |

## 11. `problem_types`
| Kolom | Tipe | Null | Constraint / Default | Keterangan |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | `PK, AUTO_INCREMENT` | Identitas jenis kerusakan |
| `category_id` | `BIGINT UNSIGNED` | NO | `FK -> device_categories.id (ON DELETE RESTRICT, ON UPDATE CASCADE)` | Kategori perangkat terkait |
| `code` | `VARCHAR(40)` | NO | `UNIQUE` | Kode standar kerusakan |
| `name` | `VARCHAR(120)` | NO | | Nama kerusakan |
| `description` | `TEXT` | YES | | Penjelasan gejala umum |
| `severity_level` | `TINYINT UNSIGNED` | NO | `DEFAULT 1`, `CHECK (severity_level BETWEEN 1 AND 5)` | Tingkat keparahan |
| `created_at` / `updated_at` / `deleted_at` | `TIMESTAMP` | YES | | Jejak waktu & soft delete |

## 12. `services`
| Kolom | Tipe | Null | Constraint / Default | Keterangan |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | `PK, AUTO_INCREMENT` | Identitas layanan mitra |
| `organization_id` | `BIGINT UNSIGNED` | NO | `FK -> organizations.id (ON DELETE RESTRICT, ON UPDATE CASCADE)` | Mitra penyedia layanan |
| `problem_type_id` | `BIGINT UNSIGNED` | NO | `FK -> problem_types.id (ON DELETE RESTRICT, ON UPDATE CASCADE)` | Jenis kerusakan yang ditangani |
| `name` | `VARCHAR(150)` | NO | | Nama layanan |
| `description` | `TEXT` | YES | | Rincian layanan |
| `base_price` | `DECIMAL(14,2)` | NO | `CHECK (base_price >= 0)` | Harga dasar (rupiah) |
| `estimated_duration_hours` | `SMALLINT UNSIGNED` | NO | `DEFAULT 24`, `CHECK (estimated_duration_hours > 0)` | Perkiraan lama pengerjaan |
| `is_active` | `BOOLEAN` | NO | `DEFAULT TRUE` | Status aktif layanan |
| `created_at` / `updated_at` / `deleted_at` | `TIMESTAMP` | YES | | Jejak waktu & soft delete |

## 13. `ai_call_logs`
| Kolom | Tipe | Null | Constraint / Default | Keterangan |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | `PK, AUTO_INCREMENT` | Identitas log pemanggilan AI (#118) |
| `user_id` | `BIGINT UNSIGNED` | YES | `FK -> users.id (ON DELETE SET NULL, ON UPDATE CASCADE)` | Pemanggil AI |
| `feature_code` | `VARCHAR(50)` | NO | `INDEX` | Nama fitur pemanggil (mis. `troubleshoot`) |
| `provider` | `VARCHAR(40)` | NO | | Penyedia (`gemini`, `fake`, dll.) |
| `model` | `VARCHAR(80)` | NO | | Nama model |
| `masked_prompt` | `MEDIUMTEXT` | NO | | Prompt setelah penyamaran PII (#125) |
| `response_text` | `MEDIUMTEXT` | YES | | Jawaban model |
| `status` | `VARCHAR(20)` | NO | `DEFAULT 'success'`, `CHECK IN ('success','failed','quota_exceeded')` | Status pemanggilan |
| `error_message` | `TEXT` | YES | | Pesan galat bila gagal |
| `prompt_tokens` | `INT UNSIGNED` | NO | `DEFAULT 0` | Jumlah token masukan |
| `completion_tokens` | `INT UNSIGNED` | NO | `DEFAULT 0` | Jumlah token keluaran |
| `estimated_cost_usd` | `DECIMAL(12,6)` | NO | `DEFAULT 0` | Perkiraan biaya |
| `latency_ms` | `INT UNSIGNED` | NO | `DEFAULT 0` | Lama respons (milidetik) |
| `created_at` | `TIMESTAMP` | NO | `CURRENT_TIMESTAMP`, `INDEX` | Waktu pemanggilan |

## Ringkasan Aturan `ON DELETE`
- **`ON DELETE RESTRICT`** dipakai pada seluruh referensi data induk dan kepemilikan penting (`organizations -> users/services`, `roles -> user_roles/roles`, `device_categories -> device_models/problem_types`, `brands -> device_models`, `device_models -> devices`, `users -> devices`, `problem_types -> services`) agar penghapusan induk tidak menghilangkan data anak atau riwayat transaksi secara tidak sengaja.
- **`ON DELETE CASCADE`** hanya dipakai pada tabel jembatan murni (`role_permissions`) dan penetapan peran pengguna (`user_roles.user_id`) yang tidak memiliki arti jika baris induknya dihapus permanen.
- **`ON DELETE SET NULL`** dipakai pada kolom jejak pelaku opsional (`users.deactivated_by`, `user_roles.assigned_by`, `ai_call_logs.user_id`) agar catatan audit/log tetap utuh meskipun akun terkait dihapus.
