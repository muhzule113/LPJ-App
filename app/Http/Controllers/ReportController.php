<?php

namespace App\Http\Controllers;

use App\Domain\Finance\FinancialCalculator;
use App\Domain\Identity\AccessibleLpjQuery;
use App\Enums\LpjStatus;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request, AccessibleLpjQuery $access, FinancialCalculator $calculator): View
    {
        abort_unless($request->user()->hasPermission('lpj.view'), 403);
        $lpjs = $access->for($request->user())->with(['unit', 'fiscalYear', 'budgetItems', 'transactions'])->get();
        $byStatus = collect(LpjStatus::cases())->map(fn ($status) => ['label' => $status->label(), 'value' => $lpjs->where('status', $status)->count()]);
        $budget = $lpjs->reduce(fn ($total, $lpj) => $calculator->add($total, $lpj->totalBudget()), '0.00');
        $realization = $lpjs->reduce(fn ($total, $lpj) => $calculator->add($total, $lpj->totalRealization()), '0.00');

        return view('reports.index', compact('byStatus', 'budget', 'realization', 'lpjs'));
    }
}
