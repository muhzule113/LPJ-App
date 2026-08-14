<?php

namespace App\Http\Controllers;

use App\Domain\Audit\AuditLogger;
use App\Domain\Documents\FileStorageService;
use App\Domain\Finance\FinancialCalculator;
use App\Domain\Identity\AccessibleLpjQuery;
use App\Domain\Lpj\LpjWorkflowService;
use App\Domain\Organization\OrganizationContext;
use App\Enums\LpjStatus;
use App\Models\Activity;
use App\Models\ExpenseCategory;
use App\Models\FiscalYear;
use App\Models\Lpj;
use App\Models\LpjBudgetItem;
use App\Models\LpjTransaction;
use App\Models\MeasurementUnit;
use App\Models\Program;
use App\Models\Unit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LpjController extends Controller
{
    public function index(Request $request, AccessibleLpjQuery $access, OrganizationContext $context): View
    {
        $this->validateSearch($request);
        $organization = $context->current();
        $sort = in_array($request->input('sort'), ['updated_at', 'starts_at', 'title', 'status'], true) ? $request->input('sort') : 'updated_at';
        $direction = $request->input('direction') === 'asc' ? 'asc' : 'desc';
        $lpjs = $this->searchQuery($request, $access)
            ->with(['unit', 'creator', 'responsibleUser', 'fiscalYear', 'activity.program', 'budgetItems', 'transactions'])
            ->orderBy($sort, $direction)
            ->paginate(12)
            ->withQueryString();

        return view('lpj.index', ['lpjs' => $lpjs, 'units' => $organization->units()->where('is_active', true)->orderBy('name')->get(), 'fiscalYears' => $organization->fiscalYears()->orderByDesc('year')->get(), 'programs' => Program::query()->whereHas('fiscalYear', fn ($q) => $q->where('organization_id', $organization->id))->orderBy('name')->get(), 'statuses' => LpjStatus::cases()]);
    }

    public function exportResults(Request $request, AccessibleLpjQuery $access, FinancialCalculator $calculator, AuditLogger $audit): StreamedResponse
    {
        abort_unless($request->user()->hasPermission('exports.create'), 403);
        $this->validateSearch($request);
        $lpjs = $this->searchQuery($request, $access)
            ->with(['unit', 'fiscalYear', 'activity.program', 'responsibleUser', 'budgetItems', 'transactions'])
            ->get();
        $audit->record('search.exported', null, null, [
            'count' => $lpjs->count(),
            'filters' => $request->only(['q', 'status', 'fiscal_year', 'unit_id', 'program_id', 'pic', 'date_from', 'date_to', 'budget_min', 'budget_max', 'realization_min', 'realization_max', 'over_budget', 'sort', 'direction']),
        ], $request->user()->id);

        return response()->streamDownload(function () use ($lpjs, $calculator): void {
            $handle = fopen('php://output', 'wb');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Nomor', 'Judul', 'Unit', 'Program', 'PIC', 'Tahun', 'Status', 'Mulai', 'Selesai', 'Anggaran', 'Realisasi', 'Saldo', 'Over-budget']);
            foreach ($lpjs as $lpj) {
                $budget = $lpj->totalBudget();
                $realization = $lpj->totalRealization();
                fputcsv($handle, [
                    $lpj->official_number ?: $lpj->draft_number,
                    $lpj->title,
                    $lpj->unit?->name,
                    $lpj->activity?->program?->name,
                    $lpj->responsibleUser?->name,
                    $lpj->fiscalYear?->year,
                    $lpj->status->label(),
                    $lpj->starts_at?->format('Y-m-d'),
                    $lpj->ends_at?->format('Y-m-d'),
                    $budget,
                    $realization,
                    $calculator->subtract($budget, $realization),
                    $calculator->greaterThan($realization, $budget) ? 'Ya' : 'Tidak',
                ]);
            }
            fclose($handle);
        }, 'lpj-hasil-pencarian-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Lpj::class);

        return view('lpj.create', $this->formData());
    }

    public function store(Request $request, LpjWorkflowService $workflow): RedirectResponse
    {
        Gate::authorize('create', Lpj::class);
        $data = $request->validate(['unit_id' => ['required', 'exists:units,id'], 'fiscal_year_id' => ['required', 'exists:fiscal_years,id'], 'activity_id' => ['nullable', 'exists:activities,id'], 'responsible_user_id' => ['nullable', 'exists:users,id'], 'title' => ['required', 'string', 'max:255'], 'location' => ['nullable', 'string', 'max:255'], 'starts_at' => ['required', 'date'], 'ends_at' => ['required', 'date'], 'participant_count' => ['nullable', 'integer', 'min:0']]);
        $lpj = $workflow->createDraft($request->user(), $data);

        return redirect()->route('lpj.edit', $lpj)->with('success', 'Draft LPJ berhasil dibuat.');
    }

    public function show(Lpj $lpj): View
    {
        Gate::authorize('view', $lpj);
        $lpj->load(['organization.settings', 'unit', 'fiscalYear', 'activity.program', 'creator', 'responsibleUser', 'template.sections', 'sections', 'budgetItems.category', 'budgetItems.measurementUnit', 'budgetItems.transactions', 'transactions.category', 'transactions.budgetItem', 'transactions.files', 'attachments.file', 'documentations.file', 'approvalCycles.steps.findings', 'statusHistories.actor', 'versions.exports', 'approvedVersion.verificationToken']);

        return view('lpj.show', ['lpj' => $lpj, 'calculator' => app(FinancialCalculator::class)]);
    }

    public function edit(Lpj $lpj): View
    {
        Gate::authorize('update', $lpj);
        $lpj->load(['unit', 'fiscalYear', 'activity', 'sections', 'budgetItems.category', 'budgetItems.measurementUnit', 'transactions.category', 'transactions.budgetItem', 'transactions.files']);

        return view('lpj.edit', $this->formData() + ['lpj' => $lpj]);
    }

    public function update(Request $request, Lpj $lpj, LpjWorkflowService $workflow): RedirectResponse
    {
        Gate::authorize('update', $lpj);
        $data = $request->validate(['title' => ['required', 'string', 'max:255'], 'location' => ['nullable', 'string', 'max:255'], 'starts_at' => ['required', 'date'], 'ends_at' => ['required', 'date'], 'participant_count' => ['nullable', 'integer', 'min:0'], 'over_budget_justification' => ['nullable', 'string', 'max:10000'], 'lock_version' => ['required', 'integer']]);
        $workflow->updateDraft($request->user(), $lpj, $data, (int) $data['lock_version']);

        return back()->with('success', 'Perubahan LPJ tersimpan.');
    }

    public function saveSection(Request $request, Lpj $lpj, string $section, LpjWorkflowService $workflow): RedirectResponse
    {
        Gate::authorize('update', $lpj);
        $data = $request->validate(['value' => ['nullable']]);
        $workflow->saveSection($request->user(), $lpj, $section, $data['value'] ?? null, $request->integer('lock_version') ?: null);

        return back()->with('success', 'Bagian narasi tersimpan.');
    }

    public function storeBudget(Request $request, Lpj $lpj, LpjWorkflowService $workflow): RedirectResponse
    {
        Gate::authorize('update', $lpj);
        $data = $request->validate(['expense_category_id' => ['required', 'exists:expense_categories,id'], 'measurement_unit_id' => ['nullable', 'exists:measurement_units,id'], 'code' => ['nullable', 'string', 'max:50'], 'description' => ['required', 'string', 'max:500'], 'volume' => ['required'], 'unit_price' => ['required']]);
        $workflow->addBudgetItem($request->user(), $lpj, $data);

        return back()->with('success', 'Item anggaran ditambahkan.');
    }

    public function deleteBudget(Request $request, Lpj $lpj, LpjBudgetItem $item, LpjWorkflowService $workflow): RedirectResponse
    {
        Gate::authorize('update', $lpj);
        $workflow->deleteBudgetItem($request->user(), $lpj, $item);

        return back()->with('success', 'Item anggaran dihapus.');
    }

    public function updateBudget(Request $request, Lpj $lpj, LpjBudgetItem $item, LpjWorkflowService $workflow): RedirectResponse
    {
        Gate::authorize('update', $lpj);
        $data = $request->validate(['expense_category_id' => ['required', 'exists:expense_categories,id'], 'measurement_unit_id' => ['nullable', 'exists:measurement_units,id'], 'code' => ['nullable', 'string', 'max:50'], 'description' => ['required', 'string', 'max:500'], 'volume' => ['required'], 'unit_price' => ['required']]);
        $workflow->updateBudgetItem($request->user(), $lpj, $item, $data);

        return back()->with('success', 'Item anggaran diperbarui.');
    }

    public function storeTransaction(Request $request, Lpj $lpj, LpjWorkflowService $workflow): RedirectResponse
    {
        Gate::authorize('update', $lpj);
        $data = $request->validate(['lpj_budget_item_id' => ['nullable', 'exists:lpj_budget_items,id'], 'expense_category_id' => ['required', 'exists:expense_categories,id'], 'transaction_date' => ['required', 'date'], 'receipt_number' => ['nullable', 'string', 'max:100'], 'payee_name' => ['required', 'string', 'max:180'], 'description' => ['required', 'string', 'max:500'], 'gross_amount' => ['required'], 'tax_amount' => ['nullable'], 'other_deduction' => ['nullable'], 'notes' => ['nullable', 'string']]);
        $workflow->addTransaction($request->user(), $lpj, $data);

        return back()->with('success', 'Transaksi ditambahkan. Unggah bukti pada baris transaksi.');
    }

    public function updateTransaction(Request $request, Lpj $lpj, LpjTransaction $transaction, LpjWorkflowService $workflow): RedirectResponse
    {
        Gate::authorize('update', $lpj);
        abort_unless($transaction->lpj_id === $lpj->id, 404);
        $data = $request->validate(['lpj_budget_item_id' => ['nullable', 'exists:lpj_budget_items,id'], 'expense_category_id' => ['required', 'exists:expense_categories,id'], 'transaction_date' => ['required', 'date'], 'receipt_number' => ['nullable', 'string', 'max:100'], 'payee_name' => ['required', 'string', 'max:180'], 'description' => ['required', 'string', 'max:500'], 'gross_amount' => ['required'], 'tax_amount' => ['nullable'], 'other_deduction' => ['nullable'], 'notes' => ['nullable', 'string']]);
        $workflow->updateTransaction($request->user(), $lpj, $transaction, $data);

        return back()->with('success', 'Transaksi diperbarui.');
    }

    public function deleteTransaction(Request $request, Lpj $lpj, LpjTransaction $transaction, LpjWorkflowService $workflow): RedirectResponse
    {
        Gate::authorize('update', $lpj);
        abort_unless($transaction->lpj_id === $lpj->id, 404);
        $workflow->deleteTransaction($request->user(), $lpj, $transaction);

        return back()->with('success', 'Transaksi dihapus dari draft.');
    }

    public function uploadReceipt(Request $request, Lpj $lpj, LpjTransaction $transaction, FileStorageService $files): RedirectResponse
    {
        Gate::authorize('update', $lpj);
        abort_unless($transaction->lpj_id === $lpj->id, 404);
        $request->validate(['file' => ['required', 'file', 'max:10240']]);
        $file = $files->store($request->file('file'), $request->user()->id, 'lpj/'.$lpj->public_id.'/receipts');
        $transaction->files()->syncWithoutDetaching([$file->id => ['file_role' => 'receipt', 'sort_order' => 1]]);

        return back()->with('success', 'Bukti transaksi tersimpan dan lolos validasi server.');
    }

    public function uploadAttachment(Request $request, Lpj $lpj, FileStorageService $files): RedirectResponse
    {
        Gate::authorize('update', $lpj);
        $data = $request->validate(['file' => ['required', 'file', 'max:10240'], 'category' => ['required', 'string', 'max:80'], 'title' => ['required', 'string', 'max:255'], 'description' => ['nullable', 'string']]);
        $file = $files->store($request->file('file'), $request->user()->id, 'lpj/'.$lpj->public_id.'/attachments');
        $lpj->attachments()->create(['file_id' => $file->id, 'category' => $data['category'], 'title' => $data['title'], 'description' => $data['description'] ?? null, 'sort_order' => ((int) $lpj->attachments()->max('sort_order')) + 1]);

        return back()->with('success', 'Lampiran tersimpan.');
    }

    public function uploadDocumentation(Request $request, Lpj $lpj, FileStorageService $files): RedirectResponse
    {
        Gate::authorize('update', $lpj);
        $data = $request->validate(['file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:10240'], 'caption' => ['required', 'string', 'max:255'], 'taken_at' => ['nullable', 'date'], 'location' => ['nullable', 'string', 'max:255']]);
        $file = $files->store($request->file('file'), $request->user()->id, 'lpj/'.$lpj->public_id.'/documentation');
        $lpj->documentations()->create(['file_id' => $file->id, 'caption' => $data['caption'], 'taken_at' => $data['taken_at'] ?? null, 'location' => $data['location'] ?? null, 'sort_order' => ((int) $lpj->documentations()->max('sort_order')) + 1]);

        return back()->with('success', 'Dokumentasi tersimpan.');
    }

    public function submit(Request $request, Lpj $lpj, LpjWorkflowService $workflow): RedirectResponse
    {
        Gate::authorize('submit', $lpj);
        $workflow->submit($request->user(), $lpj);

        return redirect()->route('lpj.show', $lpj)->with('success', 'LPJ diajukan untuk verifikasi.');
    }

    public function startVerification(Request $request, Lpj $lpj, LpjWorkflowService $workflow): RedirectResponse
    {
        Gate::authorize('verify', $lpj);
        $workflow->startVerification($request->user(), $lpj);

        return back()->with('success', 'Verifikasi dimulai.');
    }

    public function decideVerification(Request $request, Lpj $lpj, LpjWorkflowService $workflow): RedirectResponse
    {
        Gate::authorize('verify', $lpj);
        $data = $request->validate(['decision' => ['required', 'in:verify,revision'], 'note' => ['nullable', 'string', 'max:10000'], 'findings' => ['nullable', 'array'], 'findings.*.message' => ['nullable', 'string', 'max:2000'], 'findings.*.severity' => ['nullable', 'in:info,warning,error']]);
        $workflow->decideVerification($request->user(), $lpj, $data['decision'], $data['note'] ?? null, $data['findings'] ?? []);

        return back()->with('success', $data['decision'] === 'verify' ? 'LPJ terverifikasi dan diteruskan.' : 'Permintaan revisi tercatat.');
    }

    public function decideApproval(Request $request, Lpj $lpj, LpjWorkflowService $workflow): RedirectResponse
    {
        Gate::authorize('approve', $lpj);
        $data = $request->validate(['decision' => ['required', 'in:approve,revision,reject'], 'note' => ['nullable', 'string', 'max:10000'], 'findings' => ['nullable', 'array'], 'findings.*.message' => ['nullable', 'string', 'max:2000'], 'findings.*.severity' => ['nullable', 'in:info,warning,error']]);
        $workflow->decideApproval($request->user(), $lpj, $data['decision'], $data['note'] ?? null, $data['findings'] ?? []);

        return back()->with('success', match ($data['decision']) {
            'approve' => 'LPJ disetujui dan dokumen final sedang dibuat.', 'reject' => 'LPJ ditolak secara final.', default => 'Permintaan revisi tercatat.'
        });
    }

    public function archive(Request $request, Lpj $lpj, LpjWorkflowService $workflow): RedirectResponse
    {
        Gate::authorize('archive', $lpj);
        $workflow->archive($request->user(), $lpj);

        return back()->with('success', 'LPJ diarsipkan.');
    }

    public function duplicate(Request $request, Lpj $lpj, LpjWorkflowService $workflow): RedirectResponse
    {
        Gate::authorize('view', $lpj);
        $copy = $workflow->duplicate($request->user(), $lpj);

        return redirect()->route('lpj.edit', $copy)->with('success', 'LPJ diduplikasi sebagai draft baru.');
    }

    private function formData(): array
    {
        return ['units' => Unit::query()->where('is_active', true)->orderBy('name')->get(), 'fiscalYears' => FiscalYear::query()->whereIn('status', ['planned', 'active'])->orderByDesc('year')->get(), 'activities' => Activity::query()->where('is_active', true)->with('program')->orderBy('name')->get(), 'categories' => ExpenseCategory::query()->where('is_active', true)->orderBy('sort_order')->get(), 'measurementUnits' => MeasurementUnit::query()->where('is_active', true)->orderBy('name')->get(), 'calculator' => app(FinancialCalculator::class)];
    }

    private function validateSearch(Request $request): void
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'in:'.implode(',', array_map(fn ($status) => $status->value, LpjStatus::cases()))],
            'fiscal_year' => ['nullable', 'integer', 'exists:fiscal_years,id'],
            'unit_id' => ['nullable', 'integer', 'exists:units,id'],
            'program_id' => ['nullable', 'integer', 'exists:programs,id'],
            'pic' => ['nullable', 'string', 'max:120'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'budget_min' => ['nullable', 'numeric', 'min:0'],
            'budget_max' => ['nullable', 'numeric', 'min:0', 'gte:budget_min'],
            'realization_min' => ['nullable', 'numeric', 'min:0'],
            'realization_max' => ['nullable', 'numeric', 'min:0', 'gte:realization_min'],
            'over_budget' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'in:updated_at,starts_at,title,status'],
            'direction' => ['nullable', 'in:asc,desc'],
        ]);
    }

    private function searchQuery(Request $request, AccessibleLpjQuery $access)
    {
        $query = $access->for($request->user());
        $query->when($request->filled('q'), fn ($q) => $q->where(fn ($inner) => $inner->where('title', 'like', '%'.$request->string('q').'%')->orWhere('official_number', 'like', '%'.$request->string('q').'%')->orWhere('draft_number', 'like', '%'.$request->string('q').'%')));
        $query->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')));
        $query->when($request->filled('fiscal_year'), fn ($q) => $q->where('fiscal_year_id', $request->integer('fiscal_year')));
        $query->when($request->filled('unit_id'), fn ($q) => $q->where('unit_id', $request->integer('unit_id')));
        $query->when($request->filled('program_id'), fn ($q) => $q->whereHas('activity', fn ($activity) => $activity->where('program_id', $request->integer('program_id'))));
        $query->when($request->filled('pic'), fn ($q) => $q->whereHas('responsibleUser', fn ($user) => $user->where('name', 'like', '%'.$request->string('pic').'%')));
        $query->when($request->filled('date_from'), fn ($q) => $q->whereDate('starts_at', '>=', $request->date('date_from')));
        $query->when($request->filled('date_to'), fn ($q) => $q->whereDate('ends_at', '<=', $request->date('date_to')));
        $query->when($request->filled('budget_min'), fn ($q) => $q->whereRaw('(SELECT COALESCE(SUM(budgeted_amount),0) FROM lpj_budget_items WHERE lpj_budget_items.lpj_id = lpjs.id AND lpj_budget_items.deleted_at IS NULL) >= ?', [(string) $request->input('budget_min')]));
        $query->when($request->filled('budget_max'), fn ($q) => $q->whereRaw('(SELECT COALESCE(SUM(budgeted_amount),0) FROM lpj_budget_items WHERE lpj_budget_items.lpj_id = lpjs.id AND lpj_budget_items.deleted_at IS NULL) <= ?', [(string) $request->input('budget_max')]));
        $query->when($request->filled('realization_min'), fn ($q) => $q->whereRaw('(SELECT COALESCE(SUM(net_amount),0) FROM lpj_transactions WHERE lpj_transactions.lpj_id = lpjs.id AND lpj_transactions.deleted_at IS NULL) >= ?', [(string) $request->input('realization_min')]));
        $query->when($request->filled('realization_max'), fn ($q) => $q->whereRaw('(SELECT COALESCE(SUM(net_amount),0) FROM lpj_transactions WHERE lpj_transactions.lpj_id = lpjs.id AND lpj_transactions.deleted_at IS NULL) <= ?', [(string) $request->input('realization_max')]));
        $query->when($request->boolean('over_budget'), fn ($q) => $q->whereRaw('(SELECT COALESCE(SUM(net_amount),0) FROM lpj_transactions WHERE lpj_transactions.lpj_id = lpjs.id AND lpj_transactions.deleted_at IS NULL) > (SELECT COALESCE(SUM(budgeted_amount),0) FROM lpj_budget_items WHERE lpj_budget_items.lpj_id = lpjs.id AND lpj_budget_items.deleted_at IS NULL)'));

        return $query;
    }
}
