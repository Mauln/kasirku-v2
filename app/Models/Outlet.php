<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Outlet extends Model
{
    use BelongsToTenant;
    use SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'tenant_id',
        'name',
        'code',
        'address',
        'phone',
        'timezone',
        'tax_inclusive',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tax_inclusive' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function userOutlets(): HasMany
    {
        return $this->hasMany(UserOutlet::class, 'outlet_id');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_outlets', 'outlet_id', 'user_id')
            ->withPivot('role_in_outlet');
    }

    public function posDevices(): HasMany
    {
        return $this->hasMany(PosDevice::class, 'outlet_id');
    }
}
