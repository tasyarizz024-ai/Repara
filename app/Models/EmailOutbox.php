<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailOutbox extends Model
{
    protected $table = 'email_outbox';

    protected $fillable = [
        'recipient_email',
        'subject',
        'body',
        'status',
        'attempts',
        'last_error',
        'locked_at',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'locked_at' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }
}
