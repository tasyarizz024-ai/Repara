<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('status_transitions', function (Blueprint $table) {
            $table->id();
            $table->string('from_status', 40);
            $table->string('to_status', 40);
            $table->string('allowed_role', 40)->nullable();
            $table->timestamps();

            $table->unique(['from_status', 'to_status'], 'uq_status_transitions');
        });

        $transitions = [
            ['diajukan', 'diterima', 'mitra_teknisi'],
            ['diajukan', 'ditolak_mitra', 'mitra_teknisi'],
            ['diajukan', 'batal', 'pelanggan'],
            ['diterima', 'diperiksa', 'mitra_teknisi'],
            ['diterima', 'menunggu_approval_pemilik', 'mitra_teknisi'],
            ['diterima', 'menunggu_persetujuan_pelanggan', 'mitra_teknisi'],
            ['diterima', 'batal', 'pelanggan'],
            ['diperiksa', 'menunggu_approval_pemilik', 'mitra_teknisi'],
            ['diperiksa', 'menunggu_persetujuan_pelanggan', 'mitra_teknisi'],
            ['diperiksa', 'batal', 'pelanggan'],
            ['menunggu_approval_pemilik', 'menunggu_persetujuan_pelanggan', 'mitra_pemilik'],
            ['menunggu_approval_pemilik', 'ditolak_mitra', 'mitra_pemilik'],
            ['menunggu_approval_pemilik', 'batal', 'pelanggan'],
            ['menunggu_persetujuan_pelanggan', 'menunggu_dp', 'pelanggan'],
            ['menunggu_persetujuan_pelanggan', 'ditolak_pelanggan', 'pelanggan'],
            ['menunggu_persetujuan_pelanggan', 'batal', 'pelanggan'],
            ['menunggu_dp', 'dikerjakan', 'system'],
            ['menunggu_dp', 'menunggu_persetujuan_pelanggan', 'system'],
            ['menunggu_dp', 'batal', 'pelanggan'],
            ['dikerjakan', 'selesai', 'mitra_teknisi'],
            ['selesai', 'menunggu_pelunasan', 'mitra_teknisi'],
            ['menunggu_pelunasan', 'lunas_diserahkan', 'system'],
        ];

        $now = now();
        $rows = array_map(fn (array $t): array => [
            'from_status' => $t[0],
            'to_status' => $t[1],
            'allowed_role' => $t[2],
            'created_at' => $now,
            'updated_at' => $now,
        ], $transitions);

        DB::table('status_transitions')->insert($rows);

        $files = [
            database_path('sql/triggers/trg_week13_guards.sql'),
            database_path('sql/procedures/sp_ajukan_servis.sql'),
            database_path('sql/procedures/sp_buat_estimasi.sql'),
            database_path('sql/procedures/sp_alokasi_stok_savepoint.sql'),
        ];

        foreach ($files as $file) {
            DB::unprepared((string) file_get_contents($file));
        }
    }

    public function down(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_alokasi_stok_savepoint');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_buat_estimasi');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_ajukan_servis');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_service_requests_bu_cek_status');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_spare_parts_bu_cek_stok');
        Schema::dropIfExists('status_transitions');
    }
};
