<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\DeviceCategory;
use App\Models\DeviceModel;
use App\Models\Organization;
use App\Models\ProblemType;
use App\Models\Role;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class MasterCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'hp' => DeviceCategory::query()->updateOrCreate(['slug' => 'hp'], ['name' => 'HP']),
            'laptop' => DeviceCategory::query()->updateOrCreate(['slug' => 'laptop'], ['name' => 'Laptop']),
            'pc' => DeviceCategory::query()->updateOrCreate(['slug' => 'pc'], ['name' => 'PC']),
            'printer' => DeviceCategory::query()->updateOrCreate(['slug' => 'printer'], ['name' => 'Printer']),
        ];

        $brands = [
            'asus' => Brand::query()->updateOrCreate(['slug' => 'asus'], ['name' => 'ASUS']),
            'lenovo' => Brand::query()->updateOrCreate(['slug' => 'lenovo'], ['name' => 'Lenovo']),
            'xiaomi' => Brand::query()->updateOrCreate(['slug' => 'xiaomi'], ['name' => 'Xiaomi']),
            'epson' => Brand::query()->updateOrCreate(['slug' => 'epson'], ['name' => 'Epson']),
        ];

        DeviceModel::query()->updateOrCreate(
            ['brand_id' => $brands['asus']->id, 'name' => 'Vivobook 14'],
            ['category_id' => $categories['laptop']->id, 'model_code' => 'A1404', 'release_year' => 2024]
        );
        DeviceModel::query()->updateOrCreate(
            ['brand_id' => $brands['xiaomi']->id, 'name' => 'Redmi Note 12'],
            ['category_id' => $categories['hp']->id, 'model_code' => '23021RAAEG', 'release_year' => 2023]
        );
        DeviceModel::query()->updateOrCreate(
            ['brand_id' => $brands['epson']->id, 'name' => 'L3210'],
            ['category_id' => $categories['printer']->id, 'model_code' => 'C11CJ68503', 'release_year' => 2022]
        );

        $problems = [
            'laptop_dead' => ProblemType::query()->updateOrCreate(
                ['code' => 'LPT-MATI'],
                ['category_id' => $categories['laptop']->id, 'name' => 'Mati total', 'severity_level' => 5]
            ),
            'hp_screen' => ProblemType::query()->updateOrCreate(
                ['code' => 'HP-LAYAR'],
                ['category_id' => $categories['hp']->id, 'name' => 'Layar pecah', 'severity_level' => 3]
            ),
            'printer_jam' => ProblemType::query()->updateOrCreate(
                ['code' => 'PRT-MACET'],
                ['category_id' => $categories['printer']->id, 'name' => 'Printer macet', 'severity_level' => 2]
            ),
        ];

        $sari = Organization::query()->updateOrCreate(
            ['slug' => 'sari-service'],
            [
                'name' => 'Sari Service',
                'address' => 'Jl. ZA Pagar Alam No. 12, Bandar Lampung',
                'phone' => '081234567801',
                'verification_status' => 'verified',
                'verified_at' => now(),
            ]
        );

        $gadget = Organization::query()->updateOrCreate(
            ['slug' => 'lampung-gadget-care'],
            [
                'name' => 'Lampung Gadget Care',
                'address' => 'Jl. Kartini No. 45, Bandar Lampung',
                'phone' => '081234567802',
                'verification_status' => 'verified',
                'verified_at' => now(),
            ]
        );

        Service::query()->updateOrCreate(
            ['organization_id' => $sari->id, 'problem_type_id' => $problems['laptop_dead']->id, 'name' => 'Perbaikan Jalur Daya Laptop'],
            ['base_price' => 350000, 'estimated_duration_hours' => 48, 'is_active' => true]
        );

        Service::query()->updateOrCreate(
            ['organization_id' => $gadget->id, 'problem_type_id' => $problems['hp_screen']->id, 'name' => 'Penggantian Modul Layar HP'],
            ['base_price' => 420000, 'estimated_duration_hours' => 24, 'is_active' => true]
        );

        $customerRole = Role::query()->where('name', 'pelanggan')->first();
        $ownerRole = Role::query()->where('name', 'mitra_pemilik')->first();
        $techRole = Role::query()->where('name', 'mitra_teknisi')->first();
        $adminRole = Role::query()->where('name', 'admin')->first();

        $budi = User::query()->updateOrCreate(
            ['email' => 'budi@repara.local'],
            ['name' => 'Budi Santoso', 'username' => 'budi', 'password' => Hash::make('Repara#2026'), 'email_verified_at' => now()]
        );
        if ($customerRole) {
            $budi->roles()->syncWithoutDetaching([$customerRole->id]);
        }

        $sariOwner = User::query()->updateOrCreate(
            ['email' => 'sari@repara.local'],
            ['organization_id' => $sari->id, 'name' => 'Bu Sari', 'username' => 'busari', 'password' => Hash::make('Repara#2026'), 'email_verified_at' => now()]
        );
        if ($ownerRole) {
            $sariOwner->roles()->syncWithoutDetaching([$ownerRole->id]);
        }

        $dani = User::query()->updateOrCreate(
            ['email' => 'dani@repara.local'],
            ['organization_id' => $sari->id, 'name' => 'Dani Teknisi', 'username' => 'dani', 'password' => Hash::make('Repara#2026'), 'email_verified_at' => now()]
        );
        if ($techRole) {
            $dani->roles()->syncWithoutDetaching([$techRole->id]);
        }

        $rina = User::query()->updateOrCreate(
            ['email' => 'rina@repara.local'],
            ['name' => 'Rina Admin', 'username' => 'rina', 'password' => Hash::make('Repara#2026'), 'email_verified_at' => now()]
        );
        if ($adminRole) {
            $rina->roles()->syncWithoutDetaching([$adminRole->id]);
        }
    }
}
