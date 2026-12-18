<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use RuntimeException;

class EstimateApproval extends Model
{
    public $timestamps = false;

    protected $fillable = ['estimate_id', 'actor_id', 'decision', 'reason', 'decided_at'];

    protected function casts(): array
    {
        return ['decided_at' => 'datetime'];
    }

    public function save(array $options = []): bool
    {
        if ($this->exists) {
            throw new RuntimeException('Keputusan persetujuan estimasi tidak dapat diubah setelah dicatat.');
        }

        return parent::save($options);
    }

    public function delete(): ?bool
    {
        throw new RuntimeException('Keputusan persetujuan estimasi tidak dapat dihapus.');
    }
}
