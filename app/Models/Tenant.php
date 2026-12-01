<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tenant extends Model
{
    use HasUuids;
    use SoftDeletes;

    public $incrementing = false;

    protected $keyType = 'string';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
        'owner_user_id',
        'industry',
        'business_type',
        'phone',
        'email',
        'address',
        'province',
        'city',
        'district',
        'postal_code',
        'logo_url',
        'social_media',
        'status',
        'trial_ends_at',
        'read_only_at',
        'expired_banner_dismissed_at',
        'suspended_reason',
        'setup_step',
        'setup_completed_at',
        'setup_dismissed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'owner_user_id' => 'integer',
            'social_media' => 'array',
            'trial_ends_at' => 'datetime',
            'read_only_at' => 'datetime',
            'expired_banner_dismissed_at' => 'datetime',
            'setup_step' => 'integer',
            'setup_completed_at' => 'datetime',
            'setup_dismissed_at' => 'datetime',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'tenant_id');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(UserSession::class, 'tenant_id');
    }

    public function outlets(): HasMany
    {
        return $this->hasMany(Outlet::class, 'tenant_id');
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(TenantInvitation::class, 'tenant_id');
    }

    public function posDevices(): HasMany
    {
        return $this->hasMany(PosDevice::class, 'tenant_id');
    }
}
