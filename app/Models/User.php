<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;

#[Fillable([
    'organization_id',
    'name',
    'username',
    'email',
    'email_verified_at',
    'password',
    'phone',
    'address',
    'status',
    'two_factor_enabled',
    'deactivation_reason',
    'deactivated_by',
    'deactivated_at',
    'failed_attempts',
    'locked_until',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'deactivated_at' => 'datetime',
            'locked_until' => 'datetime',
            'password' => 'hashed',
            'phone' => 'encrypted',
            'address' => 'encrypted',
            'two_factor_enabled' => 'boolean',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles')
            ->withPivot(['assigned_by', 'valid_until'])
            ->withTimestamps();
    }

    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    public function socialIdentities(): HasMany
    {
        return $this->hasMany(SocialIdentity::class);
    }

    /**
     * @return array<int, string>
     */
    public function allPermissionNames(): array
    {
        return DB::table('user_roles')
            ->join('v_role_inherited_permissions as inherited', 'inherited.role_id', '=', 'user_roles.role_id')
            ->join('permissions', 'permissions.id', '=', 'inherited.permission_id')
            ->where('user_roles.user_id', $this->getKey())
            ->where(function ($query) {
                $query->whereNull('user_roles.valid_until')
                    ->orWhere('user_roles.valid_until', '>', now());
            })
            ->distinct()
            ->orderBy('permissions.name')
            ->pluck('permissions.name')
            ->all();
    }

    public function hasPermission(string $permission): bool
    {
        return in_array($permission, $this->allPermissionNames(), true);
    }
}
