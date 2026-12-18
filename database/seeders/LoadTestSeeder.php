<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Device;
use App\Models\DeviceModel;
use App\Models\Organization;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LoadTestSeeder extends Seeder
{
    private const ROW_COUNT = 50000;

    private const CHUNK_SIZE = 500;

    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            MasterCatalogSeeder::class,
        ]);

        $customer = User::query()->where('email', 'budi@repara.local')->firstOrFail();
        $organization = Organization::query()->where('slug', 'sari-service')->firstOrFail();
        $service = Service::query()->where('organization_id', $organization->id)->firstOrFail();
        $model = DeviceModel::query()->firstOrFail();
        $device = Device::query()->firstOrCreate(
            ['user_id' => $customer->id, 'nickname' => 'Perangkat Data Uji'],
            ['model_id' => $model->id]
        );

        $now = now();
        $rows = [];

        for ($sequence = 1; $sequence <= self::ROW_COUNT; $sequence++) {
            $createdAt = $now->copy()
                ->subDays($sequence % 365)
                ->subSeconds($sequence % 86400)
                ->toDateTimeString();

            $rows[] = [
                'doc_no' => sprintf('LOAD-%s-%08d', $now->format('Ym'), $sequence),
                'customer_id' => $customer->id,
                'organization_id' => $organization->id,
                'device_id' => $device->id,
                'problem_type_id' => null,
                'status' => $this->statusFor($sequence),
                'complaint' => sprintf('Data uji permintaan servis nomor %d.', $sequence),
                'total_amount' => number_format(50000 + ($sequence % 200) * 5000, 2, '.', ''),
                'idempotency_key' => sprintf('load-test-%08d', $sequence),
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ];

            if (count($rows) === self::CHUNK_SIZE) {
                DB::table('service_requests')->insertOrIgnore($rows);
                $rows = [];
            }
        }

        if ($rows !== []) {
            DB::table('service_requests')->insertOrIgnore($rows);
        }

        DB::table('service_requests as requests')
            ->where('requests.idempotency_key', 'like', 'load-test-%')
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('service_request_items')
                    ->whereColumn('service_request_items.service_request_id', 'requests.id');
            })
            ->select(['requests.id as id', 'requests.created_at'])
            ->orderBy('requests.id')
            ->chunkById(self::CHUNK_SIZE, function ($requests) use ($service): void {
                $items = $requests->map(fn (object $request): array => [
                    'service_request_id' => $request->id,
                    'item_type' => 'service',
                    'service_id' => $service->id,
                    'description' => $service->name,
                    'qty' => 1,
                    'unit_price' => $service->base_price,
                    'subtotal' => $service->base_price,
                    'created_at' => $request->created_at,
                    'updated_at' => $request->created_at,
                ])->all();

                DB::table('service_request_items')->insert($items);
            }, 'requests.id', 'id');
    }

    private function statusFor(int $sequence): string
    {
        return match ($sequence % 6) {
            0 => 'selesai',
            1 => 'diajukan',
            2 => 'diterima',
            3 => 'diperiksa',
            4 => 'menunggu_persetujuan_pelanggan',
            default => 'dikerjakan',
        };
    }
}
