<?php

declare(strict_types=1);

namespace App\Services\Ai\Contracts;

interface AiClientInterface
{
    /**
     * @return array{
     *     provider: string,
     *     model: string,
     *     text: string,
     *     prompt_tokens: int,
     *     completion_tokens: int,
     *     estimated_cost_usd: float
     * }
     */
    public function ask(string $maskedPrompt, string $featureCode = 'troubleshoot'): array;
}
