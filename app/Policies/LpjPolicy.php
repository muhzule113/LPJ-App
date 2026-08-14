<?php

namespace App\Policies;

use App\Domain\Organization\OrganizationContext;
use App\Enums\LpjStatus;
use App\Models\Lpj;
use App\Models\User;

class LpjPolicy
{
    public function view(User $user, Lpj $lpj): bool
    {
        return $this->inActiveOrganization($lpj) && $user->hasPermission('lpj.view') && $user->canAccessUnit($lpj->unit);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('lpj.create');
    }

    public function update(User $user, Lpj $lpj): bool
    {
        return $this->inActiveOrganization($lpj) && $user->hasPermission('lpj.update') && $lpj->status->canEdit() && $user->canAccessUnit($lpj->unit) && ($lpj->created_by === $user->id || $user->hasAnyRole(['super_admin', 'admin_instansi']));
    }

    public function submit(User $user, Lpj $lpj): bool
    {
        return $this->inActiveOrganization($lpj) && $user->hasPermission('lpj.submit') && $lpj->status->canEdit() && $user->canAccessUnit($lpj->unit) && ($lpj->created_by === $user->id || $user->hasAnyRole(['super_admin', 'admin_instansi']));
    }

    public function verify(User $user, Lpj $lpj): bool
    {
        return $this->inActiveOrganization($lpj) && $user->hasPermission('lpj.verify') && $user->canAccessUnit($lpj->unit) && $lpj->created_by !== $user->id && in_array($lpj->status, [LpjStatus::Submitted, LpjStatus::UnderVerification], true);
    }

    public function approve(User $user, Lpj $lpj): bool
    {
        return $this->inActiveOrganization($lpj) && $user->hasPermission('lpj.approve') && $user->canAccessUnit($lpj->unit) && $lpj->created_by !== $user->id && $lpj->status === LpjStatus::PendingApproval;
    }

    public function archive(User $user, Lpj $lpj): bool
    {
        return $this->inActiveOrganization($lpj) && $user->hasPermission('lpj.archive') && $user->canAccessUnit($lpj->unit) && $lpj->status === LpjStatus::Approved;
    }

    public function export(User $user, Lpj $lpj): bool
    {
        return $this->inActiveOrganization($lpj) && $user->hasPermission('exports.create') && $user->canAccessUnit($lpj->unit);
    }

    private function inActiveOrganization(Lpj $lpj): bool
    {
        return (int) $lpj->organization_id === (int) app(OrganizationContext::class)->current()->id;
    }
}
