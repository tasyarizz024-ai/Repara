<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Ai\ContextualAiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AiConsultController extends Controller
{
    public function store(Request $request, ContextualAiService $contextualAi): JsonResponse
    {
        $validated = $request->validate([
            'prompt' => ['required', 'string', 'max:1000'],
        ]);

        $result = $contextualAi->askWithUserContext($request->user(), $validated['prompt']);

        if (! $result['ok'] && str_contains($result['reply'], 'Permintaan ditolak')) {
            return response()->json($result, 403);
        }

        return response()->json($result, $result['ok'] ? 200 : 503);
    }
}
