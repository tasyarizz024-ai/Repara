<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiSummary extends Model
{
    protected $fillable = [
        'service_request_id',
        'source_hash',
        'summary',
        'is_accurate',
        'feedback_by',
        'feedback_at',
    ];

    protected function casts(): array
    {
        return [
            'is_accurate' => 'boolean',
            'feedback_at' => 'datetime',
        ];
    }

    public function serviceRequest(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class);
    }
}
