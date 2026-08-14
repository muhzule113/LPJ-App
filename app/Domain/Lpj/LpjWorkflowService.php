<?php

namespace App\Domain\Lpj;

use App\Domain\Audit\AuditLogger;
use App\Domain\Documents\VerificationQr;
use App\Domain\Finance\FinancialCalculator;
use App\Domain\Organization\DocumentNumberService;
use App\Domain\Organization\OrganizationContext;
use App\Enums\ApprovalStepStatus;
use App\Enums\ApprovalStepType;
use App\Enums\LpjStatus;
use App\Jobs\GenerateLpjExcel;
use App\Jobs\GenerateLpjPdf;
use App\Models\Activity;
use App\Models\ApprovalCycle;
use App\Models\ApprovalStep;
use App\Models\DocumentExport;
use App\Models\ExpenseCategory;
use App\Models\FiscalYear;
use App\Models\Lpj;
use App\Models\LpjBudgetItem;
use App\Models\LpjSection;
use App\Models\LpjStatusHistory;
use App\Models\LpjTemplate;
use App\Models\LpjTransaction;
use App\Models\LpjVersion;
use App\Models\MeasurementUnit;
use App\Models\ReviewFinding;
use App\Models\Unit;
use App\Models\User;
use App\Models\VerificationToken;
use App\Notifications\LpjStatusNotification;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

final class LpjWorkflowService
{
    public function __construct(
        private readonly FinancialCalculator $calculator,
        private readonly LpjSnapshotService $snapshots,
        private readonly AuditLogger $audit,
        private readonly DocumentNumberService $numbers,
        private readonly VerificationQr $verificationQr,
    ) {}

    public function createDraft(User $actor, array $data): Lpj
    {
        return DB::transaction(function () use ($actor, $data): Lpj {
            $template = LpjTemplate::query()
                ->where('organization_id', $this->organizationId())
                ->where('is_active', true)
                ->where('is_default', true)
                ->with('sections')
                ->first()
                ?: LpjTemplate::query()->where('organization_id', $this->organizationId())->where('is_active', true)->with('sections')->firstOrFail();
            $unitId = (int) ($data['unit_id'] ?? $actor->unitAssignments()->where('is_primary', true)->value('unit_id'));
            if (! $unitId) {
                throw ValidationException::withMessages(['unit_id' => 'Pilih unit kerja terlebih dahulu.']);
            }
            $unit = Unit::query()->where('organization_id', $this->organizationId())->findOrFail($unitId);
            if (! $actor->hasAnyRole(['super_admin', 'admin_instansi']) && ! $actor->canAccessUnit($unit)) {
                throw ValidationException::withMessages(['unit_id' => 'Unit kerja berada di luar cakupan akses Anda.']);
            }
            $fiscalYear = FiscalYear::query()->where('organization_id', $this->organizationId())->findOrFail((int) $data['fiscal_year_id']);
            if ($data['activity_id'] ?? null) {
                $activity = Activity::query()->with('program')->findOrFail((int) $data['activity_id']);
                if ($activity->program->fiscal_year_id !== $fiscalYear->id || $activity->unit_id !== $unit->id) {
                    throw ValidationException::withMessages(['activity_id' => 'Kegiatan tidak sesuai dengan unit atau tahun anggaran.']);
                }
            }
            $startsAt = CarbonImmutable::parse($data['starts_at']);
            $endsAt = CarbonImmutable::parse($data['ends_at']);
            if ($endsAt->lessThan($startsAt)) {
                throw ValidationException::withMessages(['ends_at' => 'Tanggal selesai harus setelah tanggal mulai.']);
            }

            $draft = Lpj::create([
                'organization_id' => $this->organizationId(),
                'unit_id' => $unitId,
                'fiscal_year_id' => (int) $data['fiscal_year_id'],
                'activity_id' => ($data['activity_id'] ?? null) ?: null,
                'lpj_template_id' => $template->id,
                'created_by' => $actor->id,
                'responsible_user_id' => (int) (($data['responsible_user_id'] ?? null) ?: $actor->id),
                'draft_number' => $this->uniqueDraftNumber(),
                'title' => trim((string) $data['title']),
                'location' => filled($data['location'] ?? null) ? trim((string) $data['location']) : null,
                'starts_at' => $startsAt->utc(),
                'ends_at' => $endsAt->utc(),
                'participant_count' => filled($data['participant_count'] ?? null) ? (int) $data['participant_count'] : null,
                'status' => LpjStatus::Draft,
                'lock_version' => 1,
            ]);

            foreach ($template->sections as $section) {
                LpjSection::create([
                    'lpj_id' => $draft->id,
                    'template_section_id' => $section->id,
                    'section_key' => $section->key,
                    'title' => $section->title,
                    'field_type' => $section->field_type,
                    'content_json' => ['value' => null],
                    'is_required' => $section->is_required,
                    'sort_order' => $section->sort_order,
                    'template_snapshot_json' => $section->toArray(),
                ]);
            }

            $this->history($draft, null, LpjStatus::Draft, $actor, 'Draft dibuat');
            $this->audit->record('lpj.created', $draft, null, ['status' => LpjStatus::Draft->value, 'draft_number' => $draft->draft_number], $actor->id);

            return $draft->fresh(['sections', 'unit', 'fiscalYear']);
        });
    }

    public function updateDraft(User $actor, Lpj $lpj, array $data, ?int $expectedLockVersion = null): Lpj
    {
        return DB::transaction(function () use ($actor, $lpj, $data, $expectedLockVersion): Lpj {
            $locked = Lpj::query()->whereKey($lpj->id)->lockForUpdate()->firstOrFail();
            $this->assertEditable($locked);
            $this->assertVersion($locked, $expectedLockVersion);
            $before = $locked->only(['title', 'location', 'starts_at', 'ends_at', 'participant_count', 'over_budget_justification']);
            $startsAt = CarbonImmutable::parse($data['starts_at']);
            $endsAt = CarbonImmutable::parse($data['ends_at']);
            if ($endsAt->lessThan($startsAt)) {
                throw ValidationException::withMessages(['ends_at' => 'Tanggal selesai harus setelah tanggal mulai.']);
            }
            $locked->fill([
                'title' => trim((string) $data['title']),
                'location' => filled($data['location'] ?? null) ? trim((string) $data['location']) : null,
                'starts_at' => $startsAt->utc(),
                'ends_at' => $endsAt->utc(),
                'participant_count' => filled($data['participant_count'] ?? null) ? (int) $data['participant_count'] : null,
                'over_budget_justification' => filled($data['over_budget_justification'] ?? null) ? trim((string) $data['over_budget_justification']) : null,
                'lock_version' => $locked->lock_version + 1,
            ])->save();
            $this->audit->record('lpj.updated', $locked, $before, $locked->only(['title', 'location', 'starts_at', 'ends_at', 'participant_count', 'over_budget_justification']), $actor->id);

            return $locked->fresh(['sections', 'budgetItems.category', 'budgetItems.measurementUnit', 'transactions.category']);
        });
    }

    public function saveSection(User $actor, Lpj $lpj, string $key, mixed $value, ?int $expectedLockVersion = null): LpjSection
    {
        return DB::transaction(function () use ($actor, $lpj, $key, $value, $expectedLockVersion): LpjSection {
            $locked = Lpj::query()->whereKey($lpj->id)->lockForUpdate()->firstOrFail();
            $this->assertEditable($locked);
            $this->assertVersion($locked, $expectedLockVersion);
            $section = $locked->sections()->where('section_key', $key)->firstOrFail();
            $section->update(['content_json' => ['value' => $this->sanitizeNarrative($value)]]);
            $locked->increment('lock_version');
            $this->audit->record('lpj.section_updated', $section, null, ['section_key' => $key], $actor->id);

            return $section->fresh();
        });
    }

    public function addBudgetItem(User $actor, Lpj $lpj, array $data): LpjBudgetItem
    {
        return DB::transaction(function () use ($actor, $lpj, $data): LpjBudgetItem {
            $locked = Lpj::query()->whereKey($lpj->id)->lockForUpdate()->firstOrFail();
            $this->assertEditable($locked);
            abort_unless(ExpenseCategory::query()->whereKey($data['expense_category_id'])->where('is_active', true)->exists(), 422, 'Kategori biaya tidak aktif atau tidak ditemukan.');
            if (($data['measurement_unit_id'] ?? null) && ! MeasurementUnit::query()->whereKey($data['measurement_unit_id'])->where('is_active', true)->exists()) {
                throw ValidationException::withMessages(['measurement_unit_id' => 'Satuan tidak aktif atau tidak ditemukan.']);
            }
            $volume = $this->calculator->normalize($data['volume']);
            $unitPrice = $this->calculator->normalize($data['unit_price']);
            $item = LpjBudgetItem::create([
                'lpj_id' => $locked->id,
                'expense_category_id' => (int) $data['expense_category_id'],
                'measurement_unit_id' => ($data['measurement_unit_id'] ?? null) ?: null,
                'code' => filled($data['code'] ?? null) ? trim((string) $data['code']) : null,
                'description' => trim((string) $data['description']),
                'volume' => $volume,
                'unit_price' => $unitPrice,
                'budgeted_amount' => $this->calculator->budgetSubtotal($volume, $unitPrice),
                'sort_order' => ((int) $locked->budgetItems()->max('sort_order')) + 1,
            ]);
            $locked->increment('lock_version');
            $this->audit->record('lpj.budget_item_created', $item, null, ['budgeted_amount' => $item->budgeted_amount], $actor->id);

            return $item;
        });
    }

    /**
     * Commit rows that have already passed the import preview. The active LPJ row
     * is locked again and every subtotal is recalculated before persistence.
     */
    public function importBudgetItems(User $actor, Lpj $lpj, array $rows): int
    {
        return DB::transaction(function () use ($actor, $lpj, $rows): int {
            $locked = Lpj::query()->whereKey($lpj->id)->lockForUpdate()->firstOrFail();
            $this->assertEditable($locked);
            if ($rows === []) {
                throw ValidationException::withMessages(['file' => 'Tidak ada baris anggaran valid untuk diimpor.']);
            }

            $sortOrder = ((int) $locked->budgetItems()->max('sort_order')) + 1;
            foreach ($rows as $row) {
                abort_unless(ExpenseCategory::query()->whereKey($row['expense_category_id'])->where('is_active', true)->exists(), 422, 'Kategori biaya berubah menjadi tidak aktif. Ulangi preview impor.');
                if (($row['measurement_unit_id'] ?? null) && ! MeasurementUnit::query()->whereKey($row['measurement_unit_id'])->where('is_active', true)->exists()) {
                    throw ValidationException::withMessages(['file' => 'Satuan berubah menjadi tidak aktif. Ulangi preview impor.']);
                }
                $volume = $this->calculator->normalize($row['volume']);
                $unitPrice = $this->calculator->normalize($row['unit_price']);
                LpjBudgetItem::create([
                    'lpj_id' => $locked->id,
                    'expense_category_id' => (int) $row['expense_category_id'],
                    'measurement_unit_id' => ($row['measurement_unit_id'] ?? null) ?: null,
                    'code' => filled($row['code'] ?? null) ? trim((string) $row['code']) : null,
                    'description' => trim((string) $row['description']),
                    'volume' => $volume,
                    'unit_price' => $unitPrice,
                    'budgeted_amount' => $this->calculator->budgetSubtotal($volume, $unitPrice),
                    'sort_order' => $sortOrder++,
                ]);
            }
            $locked->increment('lock_version');
            $this->audit->record('lpj.budget_items_imported', $locked, null, ['count' => count($rows)], $actor->id);

            return count($rows);
        });
    }

    public function addTransaction(User $actor, Lpj $lpj, array $data): LpjTransaction
    {
        return DB::transaction(function () use ($actor, $lpj, $data): LpjTransaction {
            $locked = Lpj::query()->whereKey($lpj->id)->lockForUpdate()->firstOrFail();
            $this->assertEditable($locked);
            abort_unless(ExpenseCategory::query()->whereKey($data['expense_category_id'])->where('is_active', true)->exists(), 422, 'Kategori biaya tidak aktif atau tidak ditemukan.');
            if (($data['lpj_budget_item_id'] ?? null) && ! $locked->budgetItems()->whereKey($data['lpj_budget_item_id'])->exists()) {
                throw ValidationException::withMessages(['lpj_budget_item_id' => 'Item anggaran harus berasal dari LPJ yang sama.']);
            }
            $transactionDate = CarbonImmutable::parse($data['transaction_date']);
            $activityStartDate = CarbonImmutable::parse($locked->starts_at)->toDateString();
            $activityEndDate = CarbonImmutable::parse($locked->ends_at)->toDateString();
            if ($transactionDate->toDateString() < $activityStartDate || $transactionDate->toDateString() > $activityEndDate) {
                throw ValidationException::withMessages(['transaction_date' => 'Tanggal transaksi harus berada dalam rentang kegiatan.']);
            }
            $gross = $this->calculator->normalize($data['gross_amount']);
            $tax = $this->calculator->normalize($data['tax_amount'] ?? '0');
            $other = $this->calculator->normalize($data['other_deduction'] ?? '0');
            $transaction = LpjTransaction::create([
                'lpj_id' => $locked->id,
                'lpj_budget_item_id' => ($data['lpj_budget_item_id'] ?? null) ?: null,
                'expense_category_id' => (int) $data['expense_category_id'],
                'transaction_date' => $transactionDate->toDateString(),
                'receipt_number' => filled($data['receipt_number'] ?? null) ? trim((string) $data['receipt_number']) : null,
                'payee_name' => trim((string) $data['payee_name']),
                'description' => trim((string) $data['description']),
                'gross_amount' => $gross,
                'tax_amount' => $tax,
                'other_deduction' => $other,
                'net_amount' => $this->calculator->netAmount($gross, $tax, $other),
                'notes' => filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null,
            ]);
            $locked->increment('lock_version');
            $this->audit->record('lpj.transaction_created', $transaction, null, ['net_amount' => $transaction->net_amount], $actor->id);

            return $transaction;
        });
    }

    public function deleteBudgetItem(User $actor, Lpj $lpj, LpjBudgetItem $item): void
    {
        DB::transaction(function () use ($actor, $lpj, $item): void {
            $locked = Lpj::query()->whereKey($lpj->id)->lockForUpdate()->firstOrFail();
            $this->assertEditable($locked);
            if ($item->lpj_id !== $locked->id || $item->transactions()->exists()) {
                throw ValidationException::withMessages(['budget' => 'Item anggaran yang sudah dipakai transaksi tidak dapat dihapus.']);
            }
            $item->delete();
            $locked->increment('lock_version');
            $this->audit->record('lpj.budget_item_deleted', $item, ['description' => $item->description], null, $actor->id);
        });
    }

    public function updateBudgetItem(User $actor, Lpj $lpj, LpjBudgetItem $item, array $data): LpjBudgetItem
    {
        return DB::transaction(function () use ($actor, $lpj, $item, $data): LpjBudgetItem {
            $locked = Lpj::query()->whereKey($lpj->id)->lockForUpdate()->firstOrFail();
            $this->assertEditable($locked);
            abort_unless($item->lpj_id === $locked->id, 404);
            abort_unless(ExpenseCategory::query()->whereKey($data['expense_category_id'])->where('is_active', true)->exists(), 422, 'Kategori biaya tidak aktif atau tidak ditemukan.');
            if (($data['measurement_unit_id'] ?? null) && ! MeasurementUnit::query()->whereKey($data['measurement_unit_id'])->where('is_active', true)->exists()) {
                throw ValidationException::withMessages(['measurement_unit_id' => 'Satuan tidak aktif atau tidak ditemukan.']);
            }
            $volume = $this->calculator->normalize($data['volume']);
            $unitPrice = $this->calculator->normalize($data['unit_price']);
            $before = $item->only(['expense_category_id', 'measurement_unit_id', 'description', 'volume', 'unit_price', 'budgeted_amount']);
            $item->update(['expense_category_id' => (int) $data['expense_category_id'], 'measurement_unit_id' => ($data['measurement_unit_id'] ?? null) ?: null, 'code' => filled($data['code'] ?? null) ? trim((string) $data['code']) : null, 'description' => trim((string) $data['description']), 'volume' => $volume, 'unit_price' => $unitPrice, 'budgeted_amount' => $this->calculator->budgetSubtotal($volume, $unitPrice)]);
            $locked->increment('lock_version');
            $this->audit->record('lpj.budget_item_updated', $item, $before, $item->only(['expense_category_id', 'measurement_unit_id', 'description', 'volume', 'unit_price', 'budgeted_amount']), $actor->id);

            return $item->fresh();
        });
    }

    public function updateTransaction(User $actor, Lpj $lpj, LpjTransaction $transaction, array $data): LpjTransaction
    {
        return DB::transaction(function () use ($actor, $lpj, $transaction, $data): LpjTransaction {
            $locked = Lpj::query()->whereKey($lpj->id)->lockForUpdate()->firstOrFail();
            $this->assertEditable($locked);
            abort_unless($transaction->lpj_id === $locked->id, 404);
            abort_unless(ExpenseCategory::query()->whereKey($data['expense_category_id'])->where('is_active', true)->exists(), 422, 'Kategori biaya tidak aktif atau tidak ditemukan.');
            if (($data['lpj_budget_item_id'] ?? null) && ! $locked->budgetItems()->whereKey($data['lpj_budget_item_id'])->exists()) {
                throw ValidationException::withMessages(['lpj_budget_item_id' => 'Item anggaran harus berasal dari LPJ yang sama.']);
            }
            $date = CarbonImmutable::parse($data['transaction_date']);
            $activityStartDate = CarbonImmutable::parse($locked->starts_at)->toDateString();
            $activityEndDate = CarbonImmutable::parse($locked->ends_at)->toDateString();
            if ($date->toDateString() < $activityStartDate || $date->toDateString() > $activityEndDate) {
                throw ValidationException::withMessages(['transaction_date' => 'Tanggal transaksi harus berada dalam rentang kegiatan.']);
            }
            $gross = $this->calculator->normalize($data['gross_amount']);
            $tax = $this->calculator->normalize($data['tax_amount'] ?? '0');
            $other = $this->calculator->normalize($data['other_deduction'] ?? '0');
            $before = $transaction->only(['expense_category_id', 'lpj_budget_item_id', 'transaction_date', 'receipt_number', 'payee_name', 'description', 'gross_amount', 'tax_amount', 'other_deduction', 'net_amount']);
            $transaction->update(['lpj_budget_item_id' => ($data['lpj_budget_item_id'] ?? null) ?: null, 'expense_category_id' => (int) $data['expense_category_id'], 'transaction_date' => $date->toDateString(), 'receipt_number' => filled($data['receipt_number'] ?? null) ? trim((string) $data['receipt_number']) : null, 'payee_name' => trim((string) $data['payee_name']), 'description' => trim((string) $data['description']), 'gross_amount' => $gross, 'tax_amount' => $tax, 'other_deduction' => $other, 'net_amount' => $this->calculator->netAmount($gross, $tax, $other), 'notes' => filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null]);
            $locked->increment('lock_version');
            $this->audit->record('lpj.transaction_updated', $transaction, $before, $transaction->only(['expense_category_id', 'lpj_budget_item_id', 'transaction_date', 'receipt_number', 'payee_name', 'description', 'gross_amount', 'tax_amount', 'other_deduction', 'net_amount']), $actor->id);

            return $transaction->fresh();
        });
    }

    public function deleteTransaction(User $actor, Lpj $lpj, LpjTransaction $transaction): void
    {
        DB::transaction(function () use ($actor, $lpj, $transaction): void {
            $locked = Lpj::query()->whereKey($lpj->id)->lockForUpdate()->firstOrFail();
            $this->assertEditable($locked);
            abort_unless($transaction->lpj_id === $locked->id, 404);
            $transaction->delete();
            $locked->increment('lock_version');
            $this->audit->record('lpj.transaction_deleted', $transaction, ['description' => $transaction->description, 'net_amount' => $transaction->net_amount], null, $actor->id);
        });
    }

    public function submit(User $actor, Lpj $lpj): Lpj
    {
        return DB::transaction(function () use ($actor, $lpj): Lpj {
            $locked = Lpj::query()->whereKey($lpj->id)->lockForUpdate()->with(['unit', 'fiscalYear', 'template', 'sections', 'budgetItems.category', 'transactions.category', 'transactions.files'])->firstOrFail();
            if (! in_array($locked->status, [LpjStatus::Draft, LpjStatus::RevisionRequired], true)) {
                throw ValidationException::withMessages(['status' => 'LPJ hanya dapat diajukan dari status draft atau perlu revisi.']);
            }
            $this->recalculateAndValidate($locked);
            $before = $locked->status->value;
            $locked->status = LpjStatus::Submitted;
            $locked->submitted_at = now('UTC');
            $locked->lock_version++;
            $locked->save();
            $version = $this->snapshots->createVersion($locked, 'submission', $actor->id);
            $cycleNumber = ((int) $locked->approvalCycles()->lockForUpdate()->max('cycle_number')) + 1;
            $cycle = ApprovalCycle::create(['lpj_id' => $locked->id, 'cycle_number' => $cycleNumber, 'started_by' => $actor->id, 'started_at' => now('UTC')]);
            $verifier = $this->findAssignee($locked, 'verifikator', $actor->id);
            $approver = $this->findAssignee($locked, 'approver', $actor->id, $verifier?->id);
            ApprovalStep::create(['approval_cycle_id' => $cycle->id, 'step_type' => ApprovalStepType::Verification, 'sequence' => 1, 'assigned_to' => $verifier?->id, 'status' => ApprovalStepStatus::Pending]);
            ApprovalStep::create(['approval_cycle_id' => $cycle->id, 'step_type' => ApprovalStepType::Approval, 'sequence' => 2, 'assigned_to' => $approver?->id, 'status' => ApprovalStepStatus::Pending]);
            $this->history($locked, LpjStatus::from($before), LpjStatus::Submitted, $actor, 'LPJ diajukan', $cycle);
            $this->audit->record('lpj.submitted', $locked, ['status' => $before], ['status' => LpjStatus::Submitted->value, 'version_id' => $version->id], $actor->id);
            $this->notifyAfterCommit($locked, 'LPJ diajukan', 'LPJ '.$locked->title.' menunggu verifikasi.', [$verifier, $actor]);

            return $locked->fresh(['approvalCycles.steps', 'versions']);
        });
    }

    public function startVerification(User $actor, Lpj $lpj): Lpj
    {
        return DB::transaction(function () use ($actor, $lpj): Lpj {
            $locked = Lpj::query()->whereKey($lpj->id)->lockForUpdate()->with('approvalCycles.steps')->firstOrFail();
            if ($locked->status !== LpjStatus::Submitted) {
                throw ValidationException::withMessages(['status' => 'LPJ tidak sedang menunggu verifikasi.']);
            }
            $cycle = $locked->approvalCycles->sortByDesc('cycle_number')->first();
            $step = $cycle?->steps->firstWhere('step_type', ApprovalStepType::Verification);
            if (! $step) {
                throw new ModelNotFoundException('Tahap verifikasi tidak ditemukan.');
            }
            $this->assertStepActor($actor, $locked, $step);
            $step->update(['assigned_to' => $step->assigned_to ?: $actor->id, 'acted_by' => null, 'status' => ApprovalStepStatus::InProgress, 'started_at' => now('UTC')]);
            $locked->status = LpjStatus::UnderVerification;
            $locked->lock_version++;
            $locked->save();
            $this->history($locked, LpjStatus::Submitted, LpjStatus::UnderVerification, $actor, 'Verifikasi dimulai', $cycle);
            $this->audit->record('lpj.verification_started', $locked, ['status' => LpjStatus::Submitted->value], ['status' => LpjStatus::UnderVerification->value], $actor->id);

            return $locked->fresh(['approvalCycles.steps']);
        });
    }

    public function decideVerification(User $actor, Lpj $lpj, string $decision, ?string $note = null, array $findings = []): Lpj
    {
        return DB::transaction(function () use ($actor, $lpj, $decision, $note, $findings): Lpj {
            $locked = Lpj::query()->whereKey($lpj->id)->lockForUpdate()->with('approvalCycles.steps')->firstOrFail();
            if ($locked->status !== LpjStatus::UnderVerification) {
                throw ValidationException::withMessages(['status' => 'LPJ belum berada pada tahap verifikasi aktif.']);
            }
            $cycle = $locked->approvalCycles->sortByDesc('cycle_number')->first();
            $step = $cycle?->steps->firstWhere('step_type', ApprovalStepType::Verification);
            if (! $step) {
                throw new ModelNotFoundException('Tahap verifikasi tidak ditemukan.');
            }
            $this->assertStepActor($actor, $locked, $step);
            if ($decision === 'revision') {
                if (blank($note) || count(array_filter($findings, fn ($finding) => filled($finding['message'] ?? null))) < 1) {
                    throw ValidationException::withMessages(['findings' => 'Permintaan revisi wajib memiliki komentar dan minimal satu temuan.']);
                }
                foreach ($findings as $finding) {
                    if (blank($finding['message'] ?? null)) {
                        continue;
                    }
                    ReviewFinding::create([
                        'approval_step_id' => $step->id,
                        'finding_type' => $finding['finding_type'] ?? 'general',
                        'reference_type' => $finding['reference_type'] ?? null,
                        'reference_public_id' => $finding['reference_public_id'] ?? null,
                        'message' => trim((string) $finding['message']),
                        'severity' => $finding['severity'] ?? 'error',
                    ]);
                }
                $step->update(['acted_by' => $actor->id, 'status' => ApprovalStepStatus::Revision, 'decision_note' => trim((string) $note), 'acted_at' => now('UTC')]);
                $cycle->update(['outcome' => 'revision', 'completed_at' => now('UTC')]);
                $locked->status = LpjStatus::RevisionRequired;
                $locked->revision_number++;
                $locked->lock_version++;
                $locked->save();
                $this->history($locked, LpjStatus::UnderVerification, LpjStatus::RevisionRequired, $actor, $note, $cycle);
                $this->audit->record('lpj.revision_requested', $locked, ['status' => LpjStatus::UnderVerification->value], ['status' => LpjStatus::RevisionRequired->value, 'reason' => $note], $actor->id);
                $this->notifyAfterCommit($locked, 'Perlu revisi', 'LPJ '.$locked->title.' perlu diperbaiki.', [$locked->creator]);
            } elseif ($decision === 'verify') {
                $step->update(['acted_by' => $actor->id, 'status' => ApprovalStepStatus::Verified, 'decision_note' => $note, 'acted_at' => now('UTC')]);
                $locked->verified_at = now('UTC');
                $locked->status = LpjStatus::Verified;
                $locked->lock_version++;
                $locked->save();
                $this->history($locked, LpjStatus::UnderVerification, LpjStatus::Verified, $actor, $note ?: 'Verifikasi selesai', $cycle);
                $locked->status = LpjStatus::PendingApproval;
                $locked->lock_version++;
                $locked->save();
                $this->history($locked, LpjStatus::Verified, LpjStatus::PendingApproval, $actor, 'Diteruskan untuk persetujuan', $cycle);
                $approval = $cycle->steps()->where('step_type', ApprovalStepType::Approval)->firstOrFail();
                $this->audit->record('lpj.verified', $locked, ['status' => LpjStatus::UnderVerification->value], ['status' => LpjStatus::PendingApproval->value], $actor->id);
                $this->notifyAfterCommit($locked, 'LPJ terverifikasi', 'LPJ '.$locked->title.' menunggu persetujuan.', [$approval->assignedTo, $locked->creator]);
            } else {
                throw ValidationException::withMessages(['decision' => 'Keputusan verifikasi tidak dikenal.']);
            }

            return $locked->fresh(['approvalCycles.steps', 'approvalCycles.steps.findings']);
        });
    }

    public function decideApproval(User $actor, Lpj $lpj, string $decision, ?string $note = null, array $findings = []): Lpj
    {
        return DB::transaction(function () use ($actor, $lpj, $decision, $note, $findings): Lpj {
            $locked = Lpj::query()->whereKey($lpj->id)->lockForUpdate()->with('approvalCycles.steps')->firstOrFail();
            if ($locked->status !== LpjStatus::PendingApproval) {
                throw ValidationException::withMessages(['status' => 'LPJ belum siap untuk keputusan approver.']);
            }
            $cycle = $locked->approvalCycles->sortByDesc('cycle_number')->first();
            $step = $cycle?->steps->firstWhere('step_type', ApprovalStepType::Approval);
            $verificationStep = $cycle?->steps->firstWhere('step_type', ApprovalStepType::Verification);
            if (! $step) {
                throw new ModelNotFoundException('Tahap persetujuan tidak ditemukan.');
            }
            $this->assertStepActor($actor, $locked, $step);
            if ($actor->id === $locked->created_by || $actor->id === $verificationStep?->acted_by) {
                throw ValidationException::withMessages(['approval' => 'Separation of duties melarang pengguna menyetujui LPJ yang dibuat atau diverifikasinya sendiri.']);
            }
            if ($decision === 'revision') {
                if (blank($note) || count(array_filter($findings, fn ($finding) => filled($finding['message'] ?? null))) < 1) {
                    throw ValidationException::withMessages(['findings' => 'Permintaan revisi wajib memiliki komentar dan minimal satu temuan.']);
                }
                foreach ($findings as $finding) {
                    if (blank($finding['message'] ?? null)) {
                        continue;
                    }
                    ReviewFinding::create(['approval_step_id' => $step->id, 'finding_type' => $finding['finding_type'] ?? 'approval', 'reference_type' => $finding['reference_type'] ?? null, 'reference_public_id' => $finding['reference_public_id'] ?? null, 'message' => trim((string) $finding['message']), 'severity' => $finding['severity'] ?? 'error']);
                }
                $step->update(['acted_by' => $actor->id, 'status' => ApprovalStepStatus::Revision, 'decision_note' => trim((string) $note), 'acted_at' => now('UTC')]);
                $cycle->update(['outcome' => 'revision', 'completed_at' => now('UTC')]);
                $locked->status = LpjStatus::RevisionRequired;
                $locked->revision_number++;
                $locked->lock_version++;
                $locked->save();
                $this->history($locked, LpjStatus::PendingApproval, LpjStatus::RevisionRequired, $actor, $note, $cycle);
                $this->audit->record('lpj.approval_revision_requested', $locked, ['status' => LpjStatus::PendingApproval->value], ['status' => LpjStatus::RevisionRequired->value], $actor->id);
                $this->notifyAfterCommit($locked, 'Perlu revisi', 'LPJ '.$locked->title.' perlu diperbaiki oleh approver.', [$locked->creator]);
            } elseif ($decision === 'approve') {
                $locked->load(['unit', 'fiscalYear', 'organization.settings']);
                $locked->official_number = $this->numbers->next($locked);
                $rawToken = Str::random(64);
                $verificationUrl = url('/verify/'.$rawToken);
                $locked->status = LpjStatus::Approved;
                $locked->approved_at = now('UTC');
                $locked->lock_version++;
                $locked->save();
                $step->update(['acted_by' => $actor->id, 'status' => ApprovalStepStatus::Approved, 'decision_note' => $note, 'acted_at' => now('UTC')]);
                $cycle->update(['outcome' => 'approved', 'completed_at' => now('UTC')]);
                $version = $this->snapshots->createVersion($locked, 'approved', $actor->id, ['verification_qr_svg' => $this->verificationQr->svg($verificationUrl)]);
                VerificationToken::create(['lpj_version_id' => $version->id, 'token_hash' => hash('sha256', $rawToken), 'is_active' => true, 'issued_at' => now('UTC')]);
                $locked->approved_version_id = $version->id;
                $locked->save();
                $this->history($locked, LpjStatus::PendingApproval, LpjStatus::Approved, $actor, $note ?: 'LPJ disetujui', $cycle);
                $this->audit->record('lpj.approved', $locked, ['status' => LpjStatus::PendingApproval->value], ['status' => LpjStatus::Approved->value, 'official_number' => $locked->official_number, 'version_id' => $version->id], $actor->id);
                $this->notifyAfterCommit($locked, 'LPJ disetujui', 'LPJ '.$locked->title.' telah disetujui.', [$locked->creator]);
                DB::afterCommit(function () use ($version, $actor): void {
                    $this->queueExports($version, $actor);
                });
            } elseif ($decision === 'reject') {
                if (blank($note)) {
                    throw ValidationException::withMessages(['note' => 'Penolakan final wajib memiliki alasan.']);
                }
                $step->update(['acted_by' => $actor->id, 'status' => ApprovalStepStatus::Rejected, 'decision_note' => trim($note), 'acted_at' => now('UTC')]);
                $cycle->update(['outcome' => 'rejected', 'completed_at' => now('UTC')]);
                $locked->status = LpjStatus::Rejected;
                $locked->lock_version++;
                $locked->save();
                $this->history($locked, LpjStatus::PendingApproval, LpjStatus::Rejected, $actor, $note, $cycle);
                $this->audit->record('lpj.rejected', $locked, ['status' => LpjStatus::PendingApproval->value], ['status' => LpjStatus::Rejected->value, 'reason' => $note], $actor->id);
                $this->notifyAfterCommit($locked, 'LPJ ditolak', 'LPJ '.$locked->title.' ditolak secara final.', [$locked->creator]);
            } else {
                throw ValidationException::withMessages(['decision' => 'Keputusan approver tidak dikenal.']);
            }

            return $locked->fresh(['approvalCycles.steps', 'approvedVersion']);
        });
    }

    public function archive(User $actor, Lpj $lpj): Lpj
    {
        return DB::transaction(function () use ($actor, $lpj): Lpj {
            $locked = Lpj::query()->whereKey($lpj->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== LpjStatus::Approved) {
                throw ValidationException::withMessages(['status' => 'Hanya LPJ disetujui yang dapat diarsipkan.']);
            }
            $locked->status = LpjStatus::Archived;
            $locked->archived_at = now('UTC');
            $locked->lock_version++;
            $locked->save();
            $this->history($locked, LpjStatus::Approved, LpjStatus::Archived, $actor, 'LPJ diarsipkan');
            $this->audit->record('lpj.archived', $locked, ['status' => LpjStatus::Approved->value], ['status' => LpjStatus::Archived->value], $actor->id);

            return $locked;
        });
    }

    public function duplicate(User $actor, Lpj $source): Lpj
    {
        return DB::transaction(function () use ($actor, $source): Lpj {
            if (! in_array($source->status, [LpjStatus::Rejected, LpjStatus::Approved, LpjStatus::Archived], true)) {
                throw ValidationException::withMessages(['status' => 'Hanya LPJ ditolak atau final yang dapat diduplikasi.']);
            }
            $draft = $this->createDraft($actor, ['unit_id' => $source->unit_id, 'fiscal_year_id' => $source->fiscal_year_id, 'activity_id' => $source->activity_id, 'responsible_user_id' => $source->responsible_user_id, 'title' => 'Salinan — '.$source->title, 'location' => $source->location, 'starts_at' => $source->starts_at, 'ends_at' => $source->ends_at, 'participant_count' => $source->participant_count]);
            foreach ($source->sections as $section) {
                $draft->sections()->where('section_key', $section->section_key)->update(['content_json' => $section->content_json]);
            }
            foreach ($source->budgetItems as $item) {
                $budgetAttributes = $item->only(['expense_category_id', 'measurement_unit_id', 'code', 'description', 'volume', 'unit_price', 'budgeted_amount', 'sort_order']);
                $budgetAttributes['lpj_id'] = $draft->id;
                LpjBudgetItem::create($budgetAttributes);
            }

            return $draft->fresh(['sections', 'budgetItems']);
        });
    }

    private function recalculateAndValidate(Lpj $lpj): void
    {
        $errors = [];
        if (blank($lpj->title)) {
            $errors['title'] = 'Judul kegiatan wajib diisi.';
        }
        if ($lpj->starts_at && $lpj->ends_at && $lpj->ends_at->lessThan($lpj->starts_at)) {
            $errors['ends_at'] = 'Tanggal selesai harus setelah tanggal mulai.';
        }
        foreach ($lpj->sections as $section) {
            $value = $section->value();
            if ($section->is_required && (is_array($value) ? count($value) === 0 : blank($value))) {
                $errors['section_'.$section->section_key] = 'Bagian '.$section->title.' wajib diisi.';
            }
        }
        if ($lpj->budgetItems->isEmpty()) {
            $errors['budget'] = 'Minimal satu item anggaran harus diisi.';
        }
        if ($lpj->transactions->isEmpty()) {
            $errors['transactions'] = 'Minimal satu transaksi harus diisi.';
        }
        foreach ($lpj->budgetItems as $item) {
            $calculated = $this->calculator->budgetSubtotal((string) $item->volume, (string) $item->unit_price);
            if (bccomp($calculated, (string) $item->budgeted_amount, 2) !== 0) {
                $item->update(['budgeted_amount' => $calculated]);
            }
        }
        foreach ($lpj->transactions as $transaction) {
            $net = $this->calculator->netAmount((string) $transaction->gross_amount, (string) $transaction->tax_amount, (string) $transaction->other_deduction);
            if (bccomp($net, (string) $transaction->net_amount, 2) !== 0) {
                $transaction->update(['net_amount' => $net]);
            }
            if ($transaction->transaction_date->lt($lpj->starts_at->toDateString()) || $transaction->transaction_date->gt($lpj->ends_at->toDateString())) {
                $errors['transaction_date_'.$transaction->public_id] = 'Tanggal transaksi harus berada dalam rentang kegiatan.';
            }
            $requiresReceipt = $transaction->category?->requires_receipt ?? true;
            if ($requiresReceipt && $transaction->files()->where('scan_status', 'clean')->count() < 1) {
                $errors['receipt_'.$transaction->public_id] = 'Setiap transaksi wajib memiliki bukti yang lolos pemeriksaan.';
            }
        }
        if ($lpj->isOverBudget() && blank($lpj->over_budget_justification)) {
            $errors['over_budget_justification'] = 'Justifikasi wajib diisi karena realisasi melebihi anggaran.';
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function assertEditable(Lpj $lpj): void
    {
        if (! $lpj->status->canEdit()) {
            throw ValidationException::withMessages(['status' => 'LPJ tidak dapat diubah pada status ini.']);
        }
    }

    private function assertVersion(Lpj $lpj, ?int $expected): void
    {
        if ($expected !== null && (int) $lpj->lock_version !== $expected) {
            throw new RuntimeException('LPJ berubah di sesi lain. Muat ulang versi terbaru sebelum menyimpan.');
        }
    }

    private function assertStepActor(User $actor, Lpj $lpj, ApprovalStep $step): void
    {
        if ($actor->id === $lpj->created_by) {
            throw ValidationException::withMessages(['approval' => 'Pembuat LPJ tidak dapat memeriksa LPJ sendiri.']);
        }
        if ($step->assigned_to && $step->assigned_to !== $actor->id && ! $actor->hasAnyRole(['super_admin', 'admin_instansi'])) {
            throw ValidationException::withMessages(['approval' => 'LPJ ini ditugaskan kepada petugas lain.']);
        }
    }

    private function history(Lpj $lpj, ?LpjStatus $from, LpjStatus $to, User $actor, ?string $reason, ?ApprovalCycle $cycle = null): void
    {
        LpjStatusHistory::create(['lpj_id' => $lpj->id, 'from_status' => $from?->value, 'to_status' => $to->value, 'actor_id' => $actor->id, 'approval_cycle_id' => $cycle?->id, 'reason' => $reason, 'occurred_at' => now('UTC')]);
    }

    private function findAssignee(Lpj $lpj, string $role, int $excludeId, ?int $secondExclude = null): ?User
    {
        return User::query()->where('is_active', true)->whereKeyNot($excludeId)->when($secondExclude, fn ($query) => $query->whereKeyNot($secondExclude))->whereHas('roles', fn ($query) => $query->where('name', $role))->where(function ($query) use ($lpj): void {
            $query->whereHas('unitAssignments', fn ($assignment) => $assignment->where('unit_id', $lpj->unit_id))->orWhereHas('roles', fn ($roleQuery) => $roleQuery->whereIn('name', ['super_admin', 'admin_instansi']));
        })->first();
    }

    private function notifyAfterCommit(Lpj $lpj, string $title, string $message, array $users): void
    {
        $users = collect($users)->filter()->unique('id')->values()->all();
        DB::afterCommit(function () use ($users, $lpj, $title, $message): void {
            foreach ($users as $user) {
                $user->notify(new LpjStatusNotification($title, $message, $lpj->public_id));
            }
        });
    }

    private function queueExports(LpjVersion $version, User $actor): void
    {
        foreach (['pdf', 'xlsx'] as $format) {
            $export = DocumentExport::create(['lpj_version_id' => $version->id, 'format' => $format, 'status' => 'queued', 'requested_by' => $actor->id, 'idempotency_key' => hash('sha256', $version->public_id.'|'.$format)]);
            if ($format === 'pdf') {
                GenerateLpjPdf::dispatch($export->id);
            } else {
                GenerateLpjExcel::dispatch($export->id);
            }
        }
    }

    private function uniqueDraftNumber(): string
    {
        do {
            $number = 'DRAFT-'.now()->format('Ymd').'-'.Str::upper(Str::random(8));
        } while (Lpj::query()->where('draft_number', $number)->exists());

        return $number;
    }

    private function organizationId(): int
    {
        return app(OrganizationContext::class)->current()->id;
    }

    private function sanitizeNarrative(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        return strip_tags($value, '<p><br><strong><em><ul><ol><li><h2><h3><table><thead><tbody><tr><th><td>');
    }
}
