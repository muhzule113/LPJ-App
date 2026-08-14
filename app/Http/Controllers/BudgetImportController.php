<?php

namespace App\Http\Controllers;

use App\Domain\Finance\BudgetImportService;
use App\Domain\Lpj\LpjWorkflowService;
use App\Models\Lpj;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BudgetImportController extends Controller
{
    public function create(Lpj $lpj): View
    {
        Gate::authorize('update', $lpj);

        return view('lpj.budget-import', ['lpj' => $lpj]);
    }

    public function preview(Request $request, Lpj $lpj, BudgetImportService $imports): View
    {
        Gate::authorize('update', $lpj);
        $data = $request->validate(['file' => ['required', 'file', 'max:10240']]);
        $preview = $imports->preview($data['file']);
        $request->session()->put($this->sessionKey($lpj), $preview);

        return view('lpj.budget-import', ['lpj' => $lpj, 'preview' => $preview]);
    }

    public function commit(Request $request, Lpj $lpj, LpjWorkflowService $workflow): RedirectResponse
    {
        Gate::authorize('update', $lpj);
        $preview = $request->session()->pull($this->sessionKey($lpj));
        abort_unless(is_array($preview) && ($preview['errors'] ?? []) === [] && ($preview['rows'] ?? []) !== [], 422, 'Preview impor tidak tersedia atau memiliki kesalahan. Unggah ulang file.');
        $count = $workflow->importBudgetItems($request->user(), $lpj, $preview['rows']);

        return redirect()->route('lpj.edit', $lpj)->with('success', $count.' item anggaran berhasil diimpor.');
    }

    private function sessionKey(Lpj $lpj): string
    {
        return 'lpj-budget-import.'.$lpj->public_id;
    }
}
