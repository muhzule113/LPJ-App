<?php

namespace App\Domain\Identity;

use App\Domain\Organization\OrganizationContext;
use App\Models\Lpj;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

final class AccessibleLpjQuery
{
    public function for(User $user): Builder
    {
        $query = Lpj::query()->where('organization_id', app(OrganizationContext::class)->current()->id);
        if ($user->hasAnyRole(['super_admin', 'admin_instansi'])) {
            return $query;
        }
        $unitIds = $user->unitAssignments()->pluck('unit_id')->all();
        foreach ($user->unitAssignments()->where('scope', 'subtree')->get() as $assignment) {
            $unitIds = array_merge($unitIds, $this->descendants((int) $assignment->unit_id));
        }

        return $query->where(function (Builder $builder) use ($user, $unitIds): void {
            $builder->where('created_by', $user->id)->orWhere('responsible_user_id', $user->id)->orWhereIn('unit_id', array_unique($unitIds));
        });
    }

    private function descendants(int $parentId): array
    {
        $children = Unit::query()->where('parent_id', $parentId)->pluck('id')->all();
        foreach ($children as $child) {
            $children = array_merge($children, $this->descendants((int) $child));
        }

        return $children;
    }
}
