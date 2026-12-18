<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Ai\AiGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AiConsultController extends Controller
{
    public function store(Request $request, AiGateway $gateway): JsonResponse
    {
        $validated = $request->validate([
            'prompt' => ['required', 'string', 'max:1000'],
        ]);

        $result = $gateway->consult($request->user(), $validated['prompt'], 'troubleshoot');

        return response()->json([
            'ok' => $result['ok'],
            'reply' => $result['reply'],
            'disclaimer' => $result['disclaimer'],
        ], $result['ok'] ? 200 : 503);
    }
}
