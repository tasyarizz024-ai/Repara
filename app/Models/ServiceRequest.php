<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class ServiceRequest extends Model
{
    protected $fillable = [
        'doc_no',
        'customer_id',
        'organization_id',
        'device_id',
        'problem_type_id',
        'status',
        'complaint',
        'total_amount',
        'idempotency_key',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function problemType(): BelongsTo
    {
        return $this->belongsTo(ProblemType::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ServiceRequestItem::class);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->hasPermission('admin.view_audit')) {
            return $query;
        }

        if ($user->organization_id !== null) {
            $query->where('organization_id', $user->organization_id);

            if ($this->hasActiveTechnicianRole($user)) {
                return $query->whereExists(function ($assignmentQuery) use ($user): void {
                    $assignmentQuery->select('service_request_assignments.id')
                        ->from('service_request_assignments')
                        ->whereColumn('service_request_assignments.service_request_id', 'service_requests.id')
                        ->where('service_request_assignments.organization_id', $user->organization_id)
                        ->where('service_request_assignments.technician_id', $user->id);
                });
            }

            return $query;
        }

        return $query->where('customer_id', $user->id);
    }

    public function isVisibleTo(User $user): bool
    {
        if ($user->hasPermission('admin.view_audit')) {
            return true;
        }

        if ($user->organization_id !== null) {
            if ((int) $this->organization_id !== (int) $user->organization_id) {
                return false;
            }

            if (! $this->hasActiveTechnicianRole($user)) {
                return true;
            }

            return DB::table('service_request_assignments')
                ->where('service_request_id', $this->id)
                ->where('organization_id', $user->organization_id)
                ->where('technician_id', $user->id)
                ->exists();
        }

        return (int) $this->customer_id === (int) $user->id;
    }

    private function hasActiveTechnicianRole(User $user): bool
    {
        return $user->roles()
            ->where('roles.name', 'mitra_teknisi')
            ->where(function ($query): void {
                $query->whereNull('user_roles.valid_until')
                    ->orWhere('user_roles.valid_until', '>', now());
            })
            ->exists();
    }
}
