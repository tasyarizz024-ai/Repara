<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ImportSparePartsRequest;
use App\Services\Inventory\SparePartCsvImporter;
use Illuminate\Http\JsonResponse;

class SparePartImportController extends Controller
{
    public function store(ImportSparePartsRequest $request, SparePartCsvImporter $importer): JsonResponse
    {
        $batch = $importer->import($request->file('file'), $request->user());

        return response()->json([
            'data' => $batch,
            'errors' => $batch->errors,
        ], $batch->failed_rows > 0 ? 207 : 201);
    }
}
