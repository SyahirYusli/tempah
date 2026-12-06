<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Multitenancy\Models\Tenant as BaseTenant;

/**
 * @property int $id
 * @property string $uuid
 * @property string $name
 * @property string $domain
 */
class Tenant extends BaseTenant
{
    use HasUuid;

    protected $fillable = ['name', 'domain'];

    /** @return HasMany<Building, $this> */
    public function buildings(): HasMany
    {
        return $this->hasMany(Building::class);
    }

    /** @return HasMany<User, $this> */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** @return HasMany<User, $this> */
    public function admins(): HasMany
    {
        return $this->users()->where('role', 'admin');
    }
}
