# Arsitektur & Panduan Pemasangan REPARA (Fitur #80)

## 1. Arsitektur Singkat
- **Aplikasi:** Laravel 13 (Blade + Bootstrap 5 Sass + Vite) dengan arsitektur *database-first*.
- **Basis Data:** MariaDB (`repara` & `repara_test`) dengan 3 akun berhak minimum: `repara_app`, `repara_report`, `repara_audit`.
- **Alur Data:** Request -> Middleware (`SecurityHeaders`, `EnsurePermission`, `AuthenticateApiKey`, `throttle:api`) -> Controller tipis -> Service (`AiGateway`, `ServiceRequestService`, `StockService`) -> MariaDB Stored Procedures (`sp_*`), Triggers (`trg_*`), Views (`v_*`), Events (`ev_*`).

## 2. Panduan Pemasangan dari Nol
1. Pastikan PHP >= 8.3 (ekstensi `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `curl`, `zip`, `intl`, `sodium`) dan MariaDB aktif dengan `event_scheduler=ON`, `log_bin=mysql-bin`, `binlog_format=ROW`, `slow_query_log=1`.
2. Buat database `repara` dan `repara_test` dengan collation `utf8mb4_unicode_ci`.
3. Jalankan:
   ```bash
   composer install
   npm install && npm run build
   cp .env.example .env
   php artisan key:generate
   php artisan migrate --seed
   ```
4. Jalankan server & pekerja: `php artisan serve`, `php artisan queue:work`, `php artisan schedule:work`.
5. Uji seluruh sistem: `composer test`.
