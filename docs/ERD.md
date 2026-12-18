# ERD Awal REPARA (Minggu 10)

Dokumen ini merancang skema awal untuk 13 tabel inti Minggu 10 (fitur #23 dan #28) sebelum migrasi dibuat.

## Diagram Relasi (Mermaid)

```mermaid
erDiagram
    organizations ||--o{ users : "memiliki anggota"
    organizations ||--o{ services : "menawarkan"

    users ||--o{ user_roles : "diberi"
    roles ||--o{ user_roles : "ditetapkan ke"
    roles ||--o{ roles : "parent_id"

    roles ||--o{ role_permissions : "memiliki"
    permissions ||--o{ role_permissions : "diberikan ke"

    device_categories ||--o{ device_categories : "parent_id"
    device_categories ||--o{ device_models : "mengelompokkan"
    device_categories ||--o{ problem_types : "memiliki jenis kerusakan"

    brands ||--o{ device_models : "memproduksi"
    device_models ||--o{ devices : "instansiasi"
    users ||--o{ devices : "memiliki perangkat"

    problem_types ||--o{ services : "ditangani oleh"
    users ||--o{ ai_call_logs : "memanggil AI"

    organizations {
        bigint id PK
        varchar name
        varchar slug UK
        text address
        text phone
        decimal latitude
        decimal longitude
        varchar verification_status
        timestamp verified_at
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at
    }

    users {
        bigint id PK
        bigint organization_id FK
        varchar name
        varchar username UK
        varchar email UK
        timestamp email_verified_at
        varchar password
        text phone
        varchar status
        varchar deactivation_reason
        bigint deactivated_by FK
        timestamp deactivated_at
        tinyint failed_attempts
        timestamp locked_until
        varchar remember_token
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at
    }

    roles {
        bigint id PK
        bigint parent_id FK
        varchar name UK
        varchar display_name
        varchar description
        timestamp created_at
        timestamp updated_at
    }

    permissions {
        bigint id PK
        varchar name UK
        varchar module
        varchar description
        timestamp created_at
        timestamp updated_at
    }

    role_permissions {
        bigint role_id PK,FK
        bigint permission_id PK,FK
        timestamp created_at
    }

    user_roles {
        bigint id PK
        bigint user_id FK
        bigint role_id FK
        bigint assigned_by FK
        timestamp valid_until
        timestamp created_at
        timestamp updated_at
    }

    device_categories {
        bigint id PK
        bigint parent_id FK
        varchar name
        varchar slug UK
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at
    }

    brands {
        bigint id PK
        varchar name UK
        varchar slug UK
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at
    }

    device_models {
        bigint id PK
        bigint category_id FK
        bigint brand_id FK
        varchar name
        varchar model_code
        smallint release_year
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at
    }

    devices {
        bigint id PK
        bigint user_id FK
        bigint model_id FK
        varchar serial_number
        text imei_encrypted
        char imei_hash
        varchar nickname
        text notes
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at
    }

    problem_types {
        bigint id PK
        bigint category_id FK
        varchar code UK
        varchar name
        text description
        tinyint severity_level
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at
    }

    services {
        bigint id PK
        bigint organization_id FK
        bigint problem_type_id FK
        varchar name
        text description
        decimal base_price
        smallint estimated_duration_hours
        boolean is_active
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at
    }

    ai_call_logs {
        bigint id PK
        bigint user_id FK
        varchar feature_code
        varchar provider
        varchar model
        mediumtext masked_prompt
        mediumtext response_text
        varchar status
        text error_message
        int prompt_tokens
        int completion_tokens
        decimal estimated_cost_usd
        int latency_ms
        timestamp created_at
    }
```

## Tambahan Minggu 12 — Batch 1

Relasi transaksi tambahan yang dibuat setelah ERD awal:

```mermaid
erDiagram
    service_requests ||--o{ estimates : "memiliki versi estimasi"
    service_requests ||--o{ service_status_history : "memiliki riwayat status"
    service_requests ||--o{ service_request_assignments : "ditugaskan ke teknisi"
    estimates ||--o{ stock_reservations : "menahan stok"
    service_request_items ||--o{ stock_reservations : "asal kebutuhan suku cadang"
    spare_parts ||--o{ stock_reservations : "dicadangkan"
    users ||--o{ ai_user_quotas : "memiliki kuota harian"
    users ||--o{ service_request_assignments : "menerima penugasan"
    services ||--o{ master_versions : "menyimpan versi lama"
    users ||--o{ master_versions : "mengubah layanan"
    organizations ||--o{ import_batches : "memiliki impor"
    import_batches ||--o{ import_errors : "mencatat error baris"
    users ||--o{ import_batches : "menjalankan impor"
    users ||--o{ estimates : "membuat dan menyetujui"
    users ||--o{ service_status_history : "mengubah status"
```

`estimates` dapat menyimpan beberapa versi untuk satu permintaan. Reservasi menunjuk rincian suku cadang tertentu agar jumlah yang ditahan dapat ditelusuri dan dilepas secara terukur.

## Alasan Normalisasi 3NF (Fitur #28)

1. **Pemisahan `brands` dari `device_models` dan `devices`:**
   - **Sebelum 3NF:** Jika nama merek (mis. "ASUS", "Apple") disimpan langsung sebagai teks di `devices` atau `device_models`, perubahan penulisan merek harus memperbarui ribuan baris dan rawan ketidakkonsistenan ("Asus" vs "ASUS"). Atribut `brands.slug` bergantung secara transitif pada nama merek, bukan pada `devices.id`.
   - **Sesudah 3NF:** `brands` berdiri sendiri dengan `UNIQUE(name)` dan `UNIQUE(slug)`. `device_models` merujuk `brand_id`.
2. **Pemisahan `device_models` dari `devices`:**
   - **Sebelum 3NF:** Menyimpan `category_id`, `brand_name`, `model_name`, dan `release_year` berulang kali di setiap baris `devices` menimbulkan dependensi transitif (`device.id -> model_id -> brand_id, category_id, release_year`).
   - **Sesudah 3NF:** `device_models` menyimpan spesifikasi model sekali saja; `devices` hanya menyimpan instans fisik milik pelanggan (`user_id`, `model_id`, `serial_number`, `imei_encrypted`).
3. **Pemisahan `problem_types` dari `services`:**
   - **Sebelum 3NF:** Jika jenis kerusakan (mis. "Layar Mati", "Baterai Kembung") ditulis sebagai teks bebas di setiap layanan mitra (`services`), setiap mitra bisa menulis istilah berbeda sehingga perbandingan harga antarmitra dan rekomendasi AI tidak dapat dikelompokkan secara konsisten.
   - **Sesudah 3NF:** `problem_types` menjadi tabel acuan terstandar per `category_id`, sedangkan `services` milik masing-masing organisasi hanya merujuk `problem_type_id` dan menyimpan harga serta estimasi durasi khusus mitra tersebut.
