<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use BelongsToTenant;
    use Notifiable;
    use SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'tenant_id',
        'name',
        'email',
        'email_verified_at',
        'password_hash',
        'phone',
        'role',
        'pin_hash',
        'pin_failed_attempts',
        'pin_locked_until',
        'avatar_url',
        'is_active',
        'onboarding_step',
        'onboarding_completed_at',
        'onboarding_skipped_survey',
        'last_login_at',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password_hash',
        'pin_hash',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'pin_failed_attempts' => 'integer',
            'pin_locked_until' => 'datetime',
            'is_active' => 'boolean',
            'onboarding_step' => 'integer',
            'onboarding_completed_at' => 'datetime',
            'onboarding_skipped_survey' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function getAuthPassword(): string
    {
        return (string) $this->password_hash;
    }

    public function getRememberTokenName(): string
    {
        return '';
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(UserSession::class, 'user_id');
    }

    public function emailVerifications(): HasMany
    {
        return $this->hasMany(EmailVerification::class, 'user_id');
    }

    public function userOutlets(): HasMany
    {
        return $this->hasMany(UserOutlet::class, 'user_id');
    }

    public function outlets(): BelongsToMany
    {
        return $this->belongsToMany(Outlet::class, 'user_outlets', 'user_id', 'outlet_id')
            ->withPivot('role_in_outlet');
    }

    public function hasOutletAccess(int $outletId): bool
    {
        if ($this->isOwner()) {
            return true;
        }

        return $this->userOutlets()->where('outlet_id', $outletId)->exists();
    }

    public function isOwner(): bool
    {
        return $this->role === 'owner';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isCashier(): bool
    {
        return $this->role === 'cashier';
    }

    public function isOnboarded(): bool
    {
        return $this->onboarding_step >= 4 || $this->onboarding_completed_at !== null;
    }
}
