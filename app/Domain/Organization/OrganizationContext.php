<?php

namespace App\Domain\Organization;

use App\Models\Organization;
use Illuminate\Support\Facades\Cache;

final class OrganizationContext
{
    public function current(): Organization
    {
        $id = Cache::remember('organization.active.id', now()->addMinutes(5), fn () => Organization::query()->where('is_active', true)->value('id'));

        return Organization::query()->with('settings')->findOrFail($id);
    }
}
