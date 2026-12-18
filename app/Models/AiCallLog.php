<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiCallLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'feature_code',
        'provider',
        'model',
        'masked_prompt',
        'response_text',
        'status',
        'error_message',
        'prompt_tokens',
        'completion_tokens',
        'estimated_cost_usd',
        'latency_ms',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'estimated_cost_usd' => 'decimal:6',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
