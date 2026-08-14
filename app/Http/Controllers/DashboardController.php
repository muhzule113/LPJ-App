<?php

namespace App\Http\Controllers;

use App\Domain\Finance\FinancialCalculator;
use App\Domain\Identity\AccessibleLpjQuery;
use App\Domain\Organization\OrganizationContext;
use App\Enums\LpjStatus;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, AccessibleLpjQuery $access, FinancialCalculator $calculator, OrganizationContext $context): View
    {
        $organization = $context->current();
        $query = $access->for($request->user());
        $fiscalYear = (int) ($request->integer('fiscal_year') ?: $organization->fiscalYears()->where('status', 'active')->value('year'));
        $unitId = $request->integer('unit_id');
        if ($fiscalYear) {
            $query->whereHas('fiscalYear', fn ($q) => $q->where('year', $fiscalYear));
        }
        if ($unitId) {
            $query->where('unit_id', $unitId);
        }
        $lpjs = (clone $query)->with(['unit', 'creator', 'fiscalYear', 'budgetItems', 'transactions'])->latest()->get();
        $statusCounts = collect(LpjStatus::cases())->mapWithKeys(fn ($status) => [$status->value => $lpjs->where('status', $status)->count()]);
        $budget = $lpjs->reduce(fn ($total, $lpj) => $calculator->add($total, $lpj->totalBudget()), '0.00');
        $realization = $lpjs->reduce(fn ($total, $lpj) => $calculator->add($total, $lpj->totalRealization()), '0.00');

        return view('dashboard', ['organization' => $organization, 'lpjs' => $lpjs->take(8), 'statusCounts' => $statusCounts, 'totalBudget' => $budget, 'totalRealization' => $realization, 'fiscalYears' => $organization->fiscalYears()->orderByDesc('year')->get(), 'units' => $organization->units()->where('is_active', true)->orderBy('name')->get(), 'selectedFiscalYear' => $fiscalYear, 'selectedUnitId' => $unitId, 'pendingCount' => $lpjs->filter(fn ($lpj) => in_array($lpj->status?->value, ['submitted', 'under_verification', 'pending_approval'], true))->count()]);
    }
}
