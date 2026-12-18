<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BackgroundJobRun extends Model
{
    protected $fillable = [
        'user_id',
        'job_name',
        'status',
        'attempts',
        'result_summary',
        'error_message',
        'finished_at',
    ];

    protected function casts(): array
    {
        return ['finished_at' => 'datetime'];
    }
}
