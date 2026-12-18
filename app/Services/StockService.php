<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\SparePart;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class StockService
{
    public function recordMovement(
        int $sparePartId,
        int $qtyChange,
        string $movementType,
        ?int $actorId = null,
        ?string $refType = null,
        ?int $refId = null,
        ?string $notes = null,
    ): StockMovement {
        if ($qtyChange === 0) {
            throw new InvalidArgumentException('Perubahan jumlah stok tidak boleh nol.');
        }

        return DB::transaction(function () use (
            $sparePartId,
            $qtyChange,
            $movementType,
            $actorId,
            $refType,
            $refId,
            $notes
        ): StockMovement {
            $part = SparePart::query()->lockForUpdate()->findOrFail($sparePartId);

            $newStock = $part->stock_qty + $qtyChange;
            if ($newStock < 0) {
                throw new InvalidArgumentException('Stok suku cadang tidak mencukupi.');
            }

            $part->forceFill(['stock_qty' => $newStock])->save();

            return StockMovement::query()->create([
                'organization_id' => $part->organization_id,
                'spare_part_id' => $part->id,
                'qty_change' => $qtyChange,
                'movement_type' => $movementType,
                'ref_type' => $refType,
                'ref_id' => $refId,
                'notes' => $notes,
                'created_by' => $actorId,
                'created_at' => now(),
            ]);
        });
    }
}
