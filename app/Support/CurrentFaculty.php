<?php

namespace App\Support;

use App\Models\Tenant;
use Illuminate\Support\Facades\Auth;

/**
 * The faculty the signed-in user belongs to. Shared with every view as $faculty.
 */
class CurrentFaculty
{
    protected ?Tenant $tenant = null;

    public function get(): ?Tenant
    {
        return $this->tenant ??= Auth::user()?->tenant;
    }

    public function id(): ?int
    {
        return $this->get()?->id;
    }

    public function name(): string
    {
        return $this->get()->name ?? config('app.name');
    }
}
