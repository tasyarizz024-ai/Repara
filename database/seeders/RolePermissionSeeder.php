<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $owner = Role::query()->updateOrCreate(
            ['name' => 'mitra_pemilik'],
            [
                'parent_id' => null,
                'display_name' => 'Mitra Pemilik',
                'description' => 'Mengelola mitra, menyetujui estimasi di atas ambang',
            ]
        );

        $technician = Role::query()->updateOrCreate(
            ['name' => 'mitra_teknisi'],
            [
                'parent_id' => $owner->id,
                'display_name' => 'Mitra Teknisi',
                'description' => 'Menerima pesanan, memeriksa, membuat estimasi',
            ]
        );

        $customer = Role::query()->updateOrCreate(
            ['name' => 'pelanggan'],
            ['display_name' => 'Pelanggan', 'description' => 'Mengelola perangkat, konsultasi AI, mengajukan servis']
        );

        $admin = Role::query()->updateOrCreate(
            ['name' => 'admin'],
            ['display_name' => 'Admin Platform', 'description' => 'Verifikasi mitra, audit, evaluasi AI']
        );

        $permissionsData = [
            ['name' => 'devices.manage_own', 'module' => 'devices', 'description' => 'Kelola perangkat milik sendiri'],
            ['name' => 'ai.consult', 'module' => 'ai', 'description' => 'Konsultasi AI gejala perangkat'],
            ['name' => 'orders.create', 'module' => 'orders', 'description' => 'Ajukan permintaan servis'],
            ['name' => 'orders.approve_own', 'module' => 'orders', 'description' => 'Setujui estimasi pesanan sendiri'],
            ['name' => 'orders.diagnose', 'module' => 'orders', 'description' => 'Terima, periksa, dan buat estimasi'],
            ['name' => 'orders.approve_high_estimate', 'module' => 'orders', 'description' => 'Setujui estimasi di atas ambang'],
            ['name' => 'services.manage', 'module' => 'services', 'description' => 'Kelola layanan dan harga mitra'],
            ['name' => 'inventory.manage', 'module' => 'inventory', 'description' => 'Kelola katalog dan stok suku cadang'],
            ['name' => 'reports.view', 'module' => 'reports', 'description' => 'Melihat laporan organisasi'],
            ['name' => 'admin.verify_partner', 'module' => 'admin', 'description' => 'Verifikasi mitra baru'],
            ['name' => 'admin.view_audit', 'module' => 'admin', 'description' => 'Lihat log audit dan keamanan'],
            ['name' => 'admin.manage_ai_quotas', 'module' => 'admin', 'description' => 'Mengelola kuota AI harian pengguna'],
            ['name' => 'master.manage', 'module' => 'master', 'description' => 'Kelola data induk platform'],
        ];

        $permIds = [];
        foreach ($permissionsData as $item) {
            $perm = Permission::query()->updateOrCreate(['name' => $item['name']], $item);
            $permIds[$item['name']] = $perm->id;
        }

        $customer->permissions()->syncWithoutDetaching([
            $permIds['devices.manage_own'],
            $permIds['ai.consult'],
            $permIds['orders.create'],
            $permIds['orders.approve_own'],
        ]);

        $technician->permissions()->syncWithoutDetaching([
            $permIds['orders.diagnose'],
        ]);

        $owner->permissions()->syncWithoutDetaching([
            $permIds['orders.approve_high_estimate'],
            $permIds['services.manage'],
            $permIds['inventory.manage'],
            $permIds['reports.view'],
        ]);

        $admin->permissions()->syncWithoutDetaching([
            $permIds['ai.consult'],
            $permIds['admin.verify_partner'],
            $permIds['admin.view_audit'],
            $permIds['admin.manage_ai_quotas'],
            $permIds['reports.view'],
            $permIds['master.manage'],
        ]);
    }
}
