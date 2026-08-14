<?php

namespace App\Livewire\Lpj;

use App\Domain\Finance\FinancialCalculator;
use App\Domain\Lpj\LpjWorkflowService;
use App\Models\ExpenseCategory;
use App\Models\Lpj;
use App\Models\MeasurementUnit;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class Wizard extends Component
{
    public Lpj $lpj;

    public int $step = 1;

    public string $title = '';

    public string $location = '';

    public string $startsAt = '';

    public string $endsAt = '';

    public ?int $participantCount = null;

    public string $overBudgetJustification = '';

    public array $narratives = [];

    public array $budgetForm = ['expense_category_id' => '', 'measurement_unit_id' => '', 'description' => '', 'volume' => '1', 'unit_price' => '0'];

    public array $transactionForm = ['lpj_budget_item_id' => '', 'expense_category_id' => '', 'transaction_date' => '', 'receipt_number' => '', 'payee_name' => '', 'description' => '', 'gross_amount' => '', 'tax_amount' => '0', 'other_deduction' => '0', 'notes' => ''];

    public ?int $editingBudgetId = null;

    public ?int $editingTransactionId = null;

    public string $saveMessage = 'Belum ada perubahan.';

    public function mount(Lpj $lpj): void
    {
        Gate::authorize('update', $lpj);
        $this->lpj = $lpj->load(['sections', 'budgetItems.category', 'budgetItems.measurementUnit', 'transactions.category', 'transactions.budgetItem']);
        $this->title = $lpj->title;
        $this->location = (string) $lpj->location;
        $this->startsAt = $lpj->starts_at?->format('Y-m-d\TH:i') ?: '';
        $this->endsAt = $lpj->ends_at?->format('Y-m-d\TH:i') ?: '';
        $this->participantCount = $lpj->participant_count;
        $this->overBudgetJustification = (string) $lpj->over_budget_justification;
        $this->narratives = $lpj->sections->mapWithKeys(fn ($section) => [$section->section_key => $section->value()])->all();
        $this->transactionForm['transaction_date'] = now()->format('Y-m-d');
    }

    public function saveBasics(LpjWorkflowService $workflow): void
    {
        $this->authorizeUpdate();
        $this->validate(['title' => ['required', 'string', 'max:255'], 'startsAt' => ['required', 'date'], 'endsAt' => ['required', 'date'], 'participantCount' => ['nullable', 'integer', 'min:0']]);
        $this->lpj = $workflow->updateDraft(auth()->user(), $this->lpj, ['title' => $this->title, 'location' => $this->location, 'starts_at' => $this->startsAt, 'ends_at' => $this->endsAt, 'participant_count' => $this->participantCount, 'over_budget_justification' => $this->overBudgetJustification], $this->lpj->lock_version);
        $this->saveMessage = 'Tersimpan '.now()->format('H:i');
    }

    public function saveNarrative(string $key, LpjWorkflowService $workflow): void
    {
        $this->authorizeUpdate();
        $workflow->saveSection(auth()->user(), $this->lpj, $key, $this->narratives[$key] ?? null, $this->lpj->lock_version);
        $this->lpj->refresh();
        $this->saveMessage = 'Narasi tersimpan '.now()->format('H:i');
    }

    public function saveBudget(LpjWorkflowService $workflow): void
    {
        $this->authorizeUpdate();
        $this->validate(['budgetForm.expense_category_id' => ['required', 'exists:expense_categories,id'], 'budgetForm.measurement_unit_id' => ['nullable', 'exists:measurement_units,id'], 'budgetForm.description' => ['required', 'string', 'max:500'], 'budgetForm.volume' => ['required'], 'budgetForm.unit_price' => ['required']]);
        if ($this->editingBudgetId) {
            $item = $this->lpj->budgetItems()->findOrFail($this->editingBudgetId);
            $workflow->updateBudgetItem(auth()->user(), $this->lpj, $item, $this->budgetForm);
        } else {
            $workflow->addBudgetItem(auth()->user(), $this->lpj, $this->budgetForm);
        }
        $this->lpj->refresh()->load(['budgetItems.category', 'budgetItems.measurementUnit']);
        $this->budgetForm = ['expense_category_id' => '', 'measurement_unit_id' => '', 'description' => '', 'volume' => '1', 'unit_price' => '0'];
        $this->editingBudgetId = null;
        $this->saveMessage = 'Item anggaran tersimpan.';
    }

    public function editBudget(int $itemId): void
    {
        $this->authorizeUpdate();
        $item = $this->lpj->budgetItems()->findOrFail($itemId);
        $this->editingBudgetId = $item->id;
        $this->budgetForm = ['expense_category_id' => (string) $item->expense_category_id, 'measurement_unit_id' => (string) ($item->measurement_unit_id ?? ''), 'description' => $item->description, 'volume' => (string) $item->volume, 'unit_price' => (string) $item->unit_price];
        $this->saveMessage = 'Mengedit item anggaran.';
    }

    public function cancelBudgetEdit(): void
    {
        $this->editingBudgetId = null;
        $this->budgetForm = ['expense_category_id' => '', 'measurement_unit_id' => '', 'description' => '', 'volume' => '1', 'unit_price' => '0'];
    }

    public function saveTransaction(LpjWorkflowService $workflow): void
    {
        $this->authorizeUpdate();
        $this->validate(['transactionForm.lpj_budget_item_id' => ['nullable', 'exists:lpj_budget_items,id'], 'transactionForm.expense_category_id' => ['required', 'exists:expense_categories,id'], 'transactionForm.transaction_date' => ['required', 'date'], 'transactionForm.payee_name' => ['required', 'string', 'max:180'], 'transactionForm.description' => ['required', 'string', 'max:500'], 'transactionForm.gross_amount' => ['required']]);
        if ($this->editingTransactionId) {
            $transaction = $this->lpj->transactions()->findOrFail($this->editingTransactionId);
            $workflow->updateTransaction(auth()->user(), $this->lpj, $transaction, $this->transactionForm);
        } else {
            $workflow->addTransaction(auth()->user(), $this->lpj, $this->transactionForm);
        }
        $this->lpj->refresh()->load(['transactions.category', 'transactions.budgetItem']);
        $this->transactionForm = ['lpj_budget_item_id' => '', 'expense_category_id' => '', 'transaction_date' => now()->format('Y-m-d'), 'receipt_number' => '', 'payee_name' => '', 'description' => '', 'gross_amount' => '', 'tax_amount' => '0', 'other_deduction' => '0', 'notes' => ''];
        $this->editingTransactionId = null;
        $this->saveMessage = 'Transaksi tersimpan.';
    }

    public function editTransaction(int $transactionId): void
    {
        $this->authorizeUpdate();
        $transaction = $this->lpj->transactions()->findOrFail($transactionId);
        $this->editingTransactionId = $transaction->id;
        $this->transactionForm = ['lpj_budget_item_id' => (string) ($transaction->lpj_budget_item_id ?? ''), 'expense_category_id' => (string) $transaction->expense_category_id, 'transaction_date' => $transaction->transaction_date?->format('Y-m-d') ?: '', 'receipt_number' => (string) $transaction->receipt_number, 'payee_name' => $transaction->payee_name, 'description' => $transaction->description, 'gross_amount' => (string) $transaction->gross_amount, 'tax_amount' => (string) $transaction->tax_amount, 'other_deduction' => (string) $transaction->other_deduction, 'notes' => (string) $transaction->notes];
        $this->saveMessage = 'Mengedit transaksi.';
    }

    public function cancelTransactionEdit(): void
    {
        $this->editingTransactionId = null;
        $this->transactionForm = ['lpj_budget_item_id' => '', 'expense_category_id' => '', 'transaction_date' => now()->format('Y-m-d'), 'receipt_number' => '', 'payee_name' => '', 'description' => '', 'gross_amount' => '', 'tax_amount' => '0', 'other_deduction' => '0', 'notes' => ''];
    }

    public function removeTransaction(int $transactionId, LpjWorkflowService $workflow): void
    {
        $this->authorizeUpdate();
        $transaction = $this->lpj->transactions()->findOrFail($transactionId);
        $workflow->deleteTransaction(auth()->user(), $this->lpj, $transaction);
        $this->lpj->refresh()->load(['transactions.category', 'transactions.budgetItem']);
        $this->saveMessage = 'Transaksi dihapus.';
    }

    public function removeBudget(int $itemId, LpjWorkflowService $workflow): void
    {
        $this->authorizeUpdate();
        $item = $this->lpj->budgetItems()->findOrFail($itemId);
        $workflow->deleteBudgetItem(auth()->user(), $this->lpj, $item);
        $this->lpj->refresh()->load(['budgetItems.category', 'budgetItems.measurementUnit']);
    }

    public function submit(LpjWorkflowService $workflow): void
    {
        $this->authorizeUpdate();
        $this->saveBasics($workflow);
        $this->lpj = $workflow->submit(auth()->user(), $this->lpj);
        $this->redirectRoute('lpj.show', ['lpj' => $this->lpj->public_id], navigate: true);
    }

    public function render()
    {
        return view('livewire.lpj.wizard', ['categories' => ExpenseCategory::query()->where('is_active', true)->orderBy('sort_order')->get(), 'measurementUnits' => MeasurementUnit::query()->where('is_active', true)->orderBy('name')->get(), 'calculator' => app(FinancialCalculator::class)]);
    }

    private function authorizeUpdate(): void
    {
        Gate::authorize('update', $this->lpj);
    }
}
