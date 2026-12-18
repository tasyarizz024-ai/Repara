<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ServiceRequest;
use App\Models\ServiceRequestItem;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ServiceRequestService
{
    /**
     * @param array<int, array{
     *     item_type: string,
     *     service_id?: int|null,
     *     spare_part_id?: int|null,
     *     description: string,
     *     qty: int,
     *     unit_price: float|int|string
     * }> $items
     */
    public function createWithItems(
        int $customerId,
        int $organizationId,
        int $deviceId,
        ?int $problemTypeId,
        string $complaint,
        array $items,
        ?string $idempotencyKey = null,
    ): ServiceRequest {
        if (count($items) === 0) {
            throw new InvalidArgumentException('Permintaan servis harus memiliki minimal satu rincian layanan atau suku cadang.');
        }

        return DB::transaction(function () use (
            $customerId,
            $organizationId,
            $deviceId,
            $problemTypeId,
            $complaint,
            $items,
            $idempotencyKey
        ): ServiceRequest {
            if ($idempotencyKey !== null) {
                $existing = ServiceRequest::query()
                    ->where('idempotency_key', $idempotencyKey)
                    ->first();
                if ($existing) {
                    return $existing->load('items');
                }
            }

            DB::statement('CALL sp_next_doc_number(?, ?, @p_doc_no)', [$organizationId, 'service_request']);
            $docNoRow = DB::selectOne('SELECT @p_doc_no AS doc_no');
            $docNo = (string) $docNoRow->doc_no;

            $header = ServiceRequest::query()->create([
                'doc_no' => $docNo,
                'customer_id' => $customerId,
                'organization_id' => $organizationId,
                'device_id' => $deviceId,
                'problem_type_id' => $problemTypeId,
                'status' => 'diajukan',
                'complaint' => $complaint,
                'total_amount' => 0,
                'idempotency_key' => $idempotencyKey,
            ]);

            foreach ($items as $item) {
                $qty = (int) $item['qty'];
                $unitPrice = (float) $item['unit_price'];
                $subtotal = round($qty * $unitPrice, 2);

                ServiceRequestItem::query()->create([
                    'service_request_id' => $header->id,
                    'item_type' => $item['item_type'],
                    'service_id' => $item['service_id'] ?? null,
                    'spare_part_id' => $item['spare_part_id'] ?? null,
                    'description' => $item['description'],
                    'qty' => $qty,
                    'unit_price' => $unitPrice,
                    'subtotal' => $subtotal,
                ]);
            }

            return $header->fresh('items');
        });
    }
}
