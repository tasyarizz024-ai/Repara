# Rencana Pemulihan Bencana (DRP), Backup, Restore & PITR (Fitur #75, #76, #81)

## 1. Target & Penanggung Jawab
- **RTO (Recovery Time Objective):** 30 menit.
- **RPO (Recovery Point Objective):** 1 menit (memanfaatkan binary log `ROW`).
- **Penanggung Jawab:** Anggota A (DBA/Keamanan) dan Anggota B (Aplikasi/Operasional).

## 2. Prosedur Backup & Restore Penuh (#75)
```powershell
# Backup penuh beserta routines, triggers, dan events
D:\xampp\mysql\bin\mysqldump.exe -u root --routines --triggers --events --single-transaction repara > backup_repara.sql

# Restore ke database verifikasi repara_restore
D:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE IF NOT EXISTS repara_restore CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
D:\xampp\mysql\bin\mysql.exe -u root repara_restore < backup_repara.sql
```

## 3. Prosedur Point-in-Time Recovery / PITR (#76)
1. Catat waktu tepat sebelum insiden (`--stop-datetime="YYYY-MM-DD HH:MM:SS"`) atau posisi binlog dari `SHOW BINARY LOGS;`.
2. Restore backup penuh terakhir ke `repara_restore`.
3. Putar ulang binlog hingga sesaat sebelum perintah `DELETE`/`DROP` yang tidak disengaja:
   ```powershell
   D:\xampp\mysql\bin\mysqlbinlog.exe --stop-datetime="2026-12-18 13:00:00" D:\xampp\mysql\data\mysql-bin.000001 | D:\xampp\mysql\bin\mysql.exe -u root repara_restore
   ```
4. Verifikasi jumlah baris pada tabel inti (`users`, `service_requests`, `spare_parts`, `audit_logs`) sebelum mengalihkan koneksi.
