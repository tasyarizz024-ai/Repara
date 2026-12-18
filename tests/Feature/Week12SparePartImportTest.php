<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ImportBatch;
use App\Models\SparePart;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Week12SparePartImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_csv_import_keeps_valid_rows_and_records_each_invalid_row(): void
    {
        $this->seed(DatabaseSeeder::class);
        $owner = User::query()->where('email', 'sari@repara.local')->firstOrFail();
        $file = $this->csvFile([
            'sku,name,unit,stock_qty,unit_price',
            'BAT-001,Baterai Uji,pcs,4,125000.00',
            'KABEL-002,Kabel Uji,pcs,dua,25000',
            'IC-003,IC Uji,pcs,2,-500',
        ]);

        $response = $this->actingAs($owner)->post('/api/v1/spare-parts/import', ['file' => $file]);

        $response->assertStatus(207)
            ->assertJsonPath('data.total_rows', 3)
            ->assertJsonPath('data.imported_rows', 1)
            ->assertJsonPath('data.failed_rows', 2)
            ->assertJsonCount(2, 'errors');

        $this->assertDatabaseHas('spare_parts', [
            'organization_id' => $owner->organization_id,
            'sku' => 'BAT-001',
            'stock_qty' => 4,
            'unit_price' => '125000.00',
        ]);
        $this->assertDatabaseHas('import_errors', ['row_number' => 3, 'sku' => 'KABEL-002']);
        $this->assertDatabaseHas('import_errors', ['row_number' => 4, 'sku' => 'IC-003']);
        $this->assertSame(1, DB::table('stock_movements')->where('movement_type', 'in')->count());
    }

    public function test_reimport_updates_catalog_without_duplicate_parts_or_repeating_initial_stock(): void
    {
        $this->seed(DatabaseSeeder::class);
        $owner = User::query()->where('email', 'sari@repara.local')->firstOrFail();
        $csv = [
            'sku,name,unit,stock_qty,unit_price',
            'BAT-REPEAT,Baterai Awal,pcs,5,100000',
        ];

        $this->actingAs($owner)
            ->post('/api/v1/spare-parts/import', ['file' => $this->csvFile($csv)])
            ->assertCreated();
        $this->post('/api/v1/spare-parts/import', ['file' => $this->csvFile($csv)])
            ->assertCreated();

        $part = SparePart::query()->where('organization_id', $owner->organization_id)
            ->where('sku', 'BAT-REPEAT')
            ->firstOrFail();

        $this->assertSame(1, SparePart::query()->where('organization_id', $owner->organization_id)->where('sku', 'BAT-REPEAT')->count());
        $this->assertSame(5, (int) $part->stock_qty);
        $this->assertSame(1, $part->movements()->count());

        $updatedCsv = [
            'sku,name,unit,stock_qty,unit_price',
            'BAT-REPEAT,Baterai Revisi,pcs,99,110000',
        ];
        $this->post('/api/v1/spare-parts/import', ['file' => $this->csvFile($updatedCsv)])->assertCreated();

        $part->refresh();
        $this->assertSame('Baterai Revisi', $part->name);
        $this->assertSame('110000.00', $part->unit_price);
        $this->assertSame(5, (int) $part->stock_qty);
        $this->assertSame(1, $part->movements()->count());
        $this->assertSame(3, ImportBatch::query()->count());
    }

    public function test_csv_import_requires_inventory_permission_and_organization(): void
    {
        $this->seed(DatabaseSeeder::class);
        $customer = User::query()->where('email', 'budi@repara.local')->firstOrFail();
        $file = $this->csvFile([
            'sku,name,unit,stock_qty,unit_price',
            'BAT-DENIED,Baterai,pcs,1,10000',
        ]);

        $this->actingAs($customer)
            ->postJson('/api/v1/spare-parts/import', ['file' => $file])
            ->assertForbidden();

        Auth::forgetGuards();
        $this->postJson('/api/v1/spare-parts/import', ['file' => $file])
            ->assertUnauthorized();

        $this->assertSame(0, ImportBatch::query()->count());
    }

    /**
     * @param  array<int, string>  $lines
     */
    private function csvFile(array $lines): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('spare-parts.csv', implode("\n", $lines));
    }
}
