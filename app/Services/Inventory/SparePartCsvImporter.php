<?php

declare(strict_types=1);

namespace App\Services\Inventory;

use App\Models\ImportBatch;
use App\Models\ImportError;
use App\Models\SparePart;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class SparePartCsvImporter
{
    private const HEADERS = ['sku', 'name', 'unit', 'stock_qty', 'unit_price'];

    public function __construct(private readonly StockService $stockService) {}

    public function import(UploadedFile $file, User $user): ImportBatch
    {
        if ($user->organization_id === null) {
            throw new InvalidArgumentException('Pengguna harus terhubung ke organisasi mitra.');
        }

        $path = $file->getRealPath();
        $handle = $path === false ? false : fopen($path, 'rb');
        if (! is_resource($handle)) {
            throw new RuntimeException('Berkas CSV tidak dapat dibaca.');
        }

        $batch = ImportBatch::query()->create([
            'organization_id' => $user->organization_id,
            'imported_by' => $user->id,
            'file_name' => mb_substr($file->getClientOriginalName(), 0, 180),
            'file_hash' => hash_file('sha256', $path),
        ]);

        $totalRows = 0;
        $importedRows = 0;
        $failedRows = 0;
        $seenSkus = [];

        try {
            $headers = fgetcsv($handle, null, ',', '"', '\\');
            if ($headers === false) {
                $this->recordError($batch, 1, null, 'Baris header CSV tidak ditemukan.', []);
                $failedRows = 1;
            } else {
                $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headers[0]) ?? (string) $headers[0];
                $headers = array_map(static fn ($value): string => trim((string) $value), $headers);

                if ($headers !== self::HEADERS) {
                    $this->recordError($batch, 1, null, 'Header harus: '.implode(',', self::HEADERS).'.', ['headers' => $headers]);
                    $failedRows = 1;
                } else {
                    $rowNumber = 1;
                    while (($values = fgetcsv($handle, null, ',', '"', '\\')) !== false) {
                        $rowNumber++;
                        if ($values === [null] || $values === []) {
                            continue;
                        }

                        $totalRows++;
                        $row = array_map(static fn ($value): string => trim((string) $value), $values);
                        $data = count($row) === count(self::HEADERS)
                            ? array_combine(self::HEADERS, $row)
                            : null;

                        try {
                            if ($data === null) {
                                throw new InvalidArgumentException('Jumlah kolom tidak sesuai header.');
                            }

                            $normalized = $this->validateRow($data);
                            if (isset($seenSkus[$normalized['sku']])) {
                                throw new InvalidArgumentException('SKU duplikat di dalam berkas CSV.');
                            }
                            $seenSkus[$normalized['sku']] = true;

                            $this->upsertRow($batch, $user, $normalized);
                            $importedRows++;
                        } catch (Throwable $exception) {
                            $failedRows++;
                            $this->recordError(
                                $batch,
                                $rowNumber,
                                $data['sku'] ?? null,
                                mb_substr($exception->getMessage(), 0, 255),
                                ['values' => $row]
                            );
                        }
                    }
                }
            }
        } finally {
            fclose($handle);
        }

        $batch->forceFill([
            'total_rows' => $totalRows,
            'imported_rows' => $importedRows,
            'failed_rows' => $failedRows,
        ])->save();

        return $batch->load('errors');
    }

    /**
     * @param  array<string, string>  $data
     * @return array{sku: string, name: string, unit: string, stock_qty: int, unit_price: string}
     */
    private function validateRow(array $data): array
    {
        foreach (self::HEADERS as $required) {
            if ($data[$required] === '') {
                throw new InvalidArgumentException("Kolom {$required} wajib diisi.");
            }
        }

        if (mb_strlen($data['sku']) > 60 || mb_strlen($data['name']) > 150 || mb_strlen($data['unit']) > 30) {
            throw new InvalidArgumentException('SKU, nama, atau satuan melebihi batas panjang.');
        }
        if (! preg_match('/^\d{1,10}$/', $data['stock_qty'])) {
            throw new InvalidArgumentException('stock_qty harus bilangan bulat nonnegatif.');
        }
        if (! preg_match('/^\d{1,12}(?:\.\d{1,2})?$/', $data['unit_price'])) {
            throw new InvalidArgumentException('unit_price harus angka nonnegatif dengan maksimal dua desimal.');
        }

        return [
            'sku' => $data['sku'],
            'name' => $data['name'],
            'unit' => $data['unit'],
            'stock_qty' => (int) $data['stock_qty'],
            'unit_price' => $data['unit_price'],
        ];
    }

    /**
     * @param  array{sku: string, name: string, unit: string, stock_qty: int, unit_price: string}  $data
     */
    private function upsertRow(ImportBatch $batch, User $user, array $data): void
    {
        DB::transaction(function () use ($batch, $user, $data): void {
            $part = SparePart::withTrashed()
                ->where('organization_id', $user->organization_id)
                ->where('sku', $data['sku'])
                ->lockForUpdate()
                ->first();

            if ($part) {
                if ($part->trashed()) {
                    $part->restore();
                }

                $part->forceFill([
                    'name' => $data['name'],
                    'unit' => $data['unit'],
                    'unit_price' => $data['unit_price'],
                ])->save();

                return;
            }

            $part = SparePart::query()->create([
                'organization_id' => $user->organization_id,
                'sku' => $data['sku'],
                'name' => $data['name'],
                'unit' => $data['unit'],
                'stock_qty' => 0,
                'unit_price' => $data['unit_price'],
            ]);

            if ($data['stock_qty'] > 0) {
                $this->stockService->recordMovement(
                    $part->id,
                    $data['stock_qty'],
                    'in',
                    $user->id,
                    refType: 'import_batch',
                    refId: $batch->id,
                    notes: 'Stok awal dari impor CSV.'
                );
            }
        });
    }

    /**
     * @param  array<string, mixed>  $rowData
     */
    private function recordError(ImportBatch $batch, int $rowNumber, ?string $sku, string $reason, array $rowData): void
    {
        ImportError::query()->create([
            'import_batch_id' => $batch->id,
            'row_number' => $rowNumber,
            'sku' => $sku,
            'reason' => $reason,
            'row_data' => $rowData,
            'created_at' => now(),
        ]);
    }
}
