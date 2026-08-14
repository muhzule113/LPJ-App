<?php

namespace App\Http\Controllers;

use App\Domain\Identity\AccessibleLpjQuery;
use App\Enums\LpjStatus;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApprovalController extends Controller
{
    public function index(Request $request, AccessibleLpjQuery $access): View
    {
        abort_unless($request->user()->hasAnyRole(['super_admin', 'admin_instansi', 'verifikator', 'approver']), 403);
        $statuses = $request->user()->hasAnyRole(['approver']) ? [LpjStatus::PendingApproval->value] : [LpjStatus::Submitted->value, LpjStatus::UnderVerification->value, LpjStatus::PendingApproval->value];
        $query = $access->for($request->user())->with(['unit', 'creator', 'fiscalYear', 'budgetItems', 'transactions'])->whereIn('status', $statuses);
        if (! $request->user()->hasAnyRole(['super_admin', 'admin_instansi'])) {
            $query->whereHas('approvalCycles.steps', fn ($step) => $step->where('assigned_to', $request->user()->id));
        }
        $lpjs = $query->latest('submitted_at')->paginate(20)->withQueryString();

        return view('approvals.index', compact('lpjs'));
    }
}
