# Pustaka Stored Routine REPARA (Fitur #71)

Seluruh logika bisnis utama berada di direktori `database/sql/` dan dimuat melalui migrasi Laravel.

## 1. Stored Functions (`database/sql/functions/`)
| Nama | Parameter & Keluaran | Tujuan & Contoh Pemakaian |
|---|---|---|
| `fn_valid_imei` | `(p_imei VARCHAR(32)) -> TINYINT(1)` | Validasi IMEI 15 digit memakai algoritma Luhn. `SELECT fn_valid_imei('490154203237518');` |
| `fn_valid_phone` | `(p_phone VARCHAR(30)) -> TINYINT(1)` | Validasi nomor HP Indonesia (`08`/`628`/`+628`). `SELECT fn_valid_phone('081234567890');` |
| `fn_hitung_biaya` | `(p_request_id BIGINT UNSIGNED) -> DECIMAL(14,2)` | Menghitung total rincian layanan + suku cadang. `SELECT fn_hitung_biaya(1);` |

## 2. Stored Procedures (`database/sql/procedures/`)
| Nama | Parameter | Tujuan & Contoh Pemakaian |
|---|---|---|
| `sp_next_doc_number` | `(IN org_id, IN doc_type, OUT p_doc_no)` | Nomor dokumen unik `RPR-YYYYMM-0001` dengan `FOR UPDATE`. |
| `sp_ajukan_servis` | `(IN customer_id, org_id, device_id, problem_type_id, complaint, idempotency_key, OUT req_id, doc_no, kode, pesan)` | Validasi kepemilikan perangkat, idempotensi, dan buat pesanan awal. |
| `sp_buat_estimasi` | `(IN request_id, creator_id, discount, OUT estimate_id, kode, pesan)` | Hitung biaya dan tentukan butuh persetujuan pemilik (`> Rp1.000.000`). |
| `sp_setujui_estimasi` | `(IN estimate_id, actor_id, OUT kode, pesan)` | Persetujuan atomik: kunci stok, tahan suku cadang, ubah status, dan audit. |
| `sp_alokasi_stok_savepoint` | `(IN estimate_id, OUT processed, skipped, kode, pesan)` | Alokasi stok per item memakai `SAVEPOINT`. |
| `sp_catat_pembayaran` | `(IN payment_id, new_status, provider_ref, OUT kode, pesan)` | Pembaruan pembayaran webhook & lepas stok jika gagal/kedaluwarsa. |
| `sp_batalkan_servis` | `(IN request_id, actor_id, reason, OUT kode, pesan)` | Pembatalan pesanan dan pembalikan mutasi stok. |
| `sp_retur_servis` | `(IN request_id, item_id, qty, actor_id, reason, OUT return_id, refund, kode, pesan)` | Retur sebagian suku cadang dan pengembalian stok. |
| `sp_tutup_periode` | `(IN org_id, period_ym, actor_id, OUT kode, pesan)` | Menutup periode akuntansi pada `accounting_periods`. |
| `sp_rekap_harian` | `(IN target_date DATE)` | Mengisi `summary_daily_revenue` secara idempoten. |
| `sp_hitung_biaya_penitipan` | `(IN daily_fee, OUT processed, kode, pesan)` | Kursor untuk denda penitipan pesanan `selesai` > 14 hari. |

## 3. Triggers & Events (`database/sql/triggers/` & `database/sql/events/`)
- Trigger penjaga stok (`trg_spare_parts_bu_cek_stok`), transisi status (`trg_service_requests_bu_cek_status`), total item (`trg_service_request_items_a*_total`), pemisahan tugas (`trg_estimates_bu_separation_of_duty`), periode terkunci (`trg_*_bu_periode_terkunci`), anti-siklus kategori/peran, dan audit otomatis (`trg_*_audit`).
- Event terjadwal: `ev_lepas_penahanan_stok` (tiap 1 menit) dan `ev_rekap_harian` (harian pukul `00:05`).
