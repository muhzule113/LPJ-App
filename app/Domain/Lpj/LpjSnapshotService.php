<?php

namespace App\Domain\Lpj;

use App\Domain\Support\CanonicalJson;
use App\Models\Lpj;
use App\Models\LpjVersion;
use Illuminate\Support\Carbon;

final class LpjSnapshotService
{
    public function make(Lpj $lpj, array $extra = []): array
    {
        $lpj->loadMissing([
            'organization.settings', 'unit', 'fiscalYear', 'activity.program', 'creator', 'responsibleUser',
            'template', 'sections', 'budgetItems.category', 'budgetItems.measurementUnit',
            'transactions.category', 'transactions.budgetItem', 'transactions.files', 'attachments.file',
            'documentations.file', 'approvalCycles.steps.assignedTo', 'approvalCycles.steps.actedBy',
        ]);

        $data = [
            'identity' => [
                'draft_number' => $lpj->draft_number,
                'official_number' => $lpj->official_number,
                'title' => $lpj->title,
                'location' => $lpj->location,
                'starts_at' => optional($lpj->starts_at)->toISOString(),
                'ends_at' => optional($lpj->ends_at)->toISOString(),
                'submitted_at' => optional($lpj->submitted_at)->toISOString(),
                'verified_at' => optional($lpj->verified_at)->toISOString(),
                'approved_at' => optional($lpj->approved_at)->toISOString(),
                'archived_at' => optional($lpj->archived_at)->toISOString(),
                'participant_count' => $lpj->participant_count,
                'revision_number' => $lpj->revision_number,
                'status' => $lpj->status instanceof \BackedEnum ? $lpj->status->value : (string) $lpj->status,
            ],
            'organization' => [
                'name' => $lpj->organization->name,
                'short_name' => $lpj->organization->short_name,
                'legal_identifier' => $lpj->organization->legal_identifier,
                'address' => $lpj->organization->address,
                'phone' => $lpj->organization->phone,
                'email' => $lpj->organization->email,
                'primary_color' => $lpj->organization->settings?->primary_color,
                'secondary_color' => $lpj->organization->settings?->secondary_color,
                'document_footer' => $lpj->organization->settings?->document_footer,
                'logo_file_id' => $lpj->organization->logo_file_id,
                'letterhead_file_id' => $lpj->organization->letterhead_file_id,
            ],
            'unit' => ['code' => $lpj->unit->code, 'name' => $lpj->unit->name],
            'fiscal_year' => ['year' => $lpj->fiscalYear->year, 'starts_on' => $lpj->fiscalYear->starts_on?->toDateString(), 'ends_on' => $lpj->fiscalYear->ends_on?->toDateString()],
            'activity' => $lpj->activity ? [
                'code' => $lpj->activity->code,
                'name' => $lpj->activity->name,
                'program' => $lpj->activity->program?->name,
            ] : null,
            'people' => [
                'creator' => $lpj->creator->name,
                'responsible' => $lpj->responsibleUser?->name,
            ],
            'approval' => $lpj->approvalCycles->flatMap(fn ($cycle) => $cycle->steps->map(fn ($step) => [
                'type' => $step->step_type->value,
                'status' => $step->status->value,
                'assigned_to' => $step->assignedTo?->name,
                'acted_by' => $step->actedBy?->name,
                'acted_at' => $step->acted_at?->toISOString(),
                'decision_note' => $step->decision_note,
            ]))->values()->all(),
            'template' => [
                'name' => $lpj->template->name,
                'version' => $lpj->template->version,
            ],
            'sections' => $lpj->sections->map(fn ($section) => [
                'key' => $section->section_key,
                'title' => $section->title,
                'field_type' => $section->field_type,
                'value' => $section->value(),
                'is_required' => (bool) $section->is_required,
                'sort_order' => $section->sort_order,
            ])->values()->all(),
            'budget' => $lpj->budgetItems->map(fn ($item) => [
                'public_id' => $item->public_id,
                'category' => $item->category->name,
                'category_code' => $item->category->code,
                'description' => $item->description,
                'volume' => (string) $item->volume,
                'unit' => $item->measurementUnit?->name,
                'unit_price' => (string) $item->unit_price,
                'subtotal' => (string) $item->budgeted_amount,
            ])->values()->all(),
            'transactions' => $lpj->transactions->map(fn ($transaction) => [
                'public_id' => $transaction->public_id,
                'date' => $transaction->transaction_date?->toDateString(),
                'receipt_number' => $transaction->receipt_number,
                'payee' => $transaction->payee_name,
                'description' => $transaction->description,
                'category' => $transaction->category->name,
                'gross' => (string) $transaction->gross_amount,
                'tax' => (string) $transaction->tax_amount,
                'other_deduction' => (string) $transaction->other_deduction,
                'net' => (string) $transaction->net_amount,
                'files' => $transaction->files->map(fn ($file) => ['name' => $file->original_name, 'mime_type' => $file->mime_type, 'sha256' => $file->sha256])->values()->all(),
            ])->values()->all(),
            'documentations' => $lpj->documentations->map(fn ($documentation) => [
                'caption' => $documentation->caption,
                'taken_at' => $documentation->taken_at?->toISOString(),
                'location' => $documentation->location,
                'file_name' => $documentation->file->original_name,
            ])->values()->all(),
            'attachments' => $lpj->attachments->map(fn ($attachment) => [
                'category' => $attachment->category,
                'title' => $attachment->title,
                'description' => $attachment->description,
                'is_required' => (bool) $attachment->is_required,
                'file_name' => $attachment->file->original_name,
            ])->values()->all(),
            'financial_totals' => [
                'budget' => $lpj->totalBudget(),
                'realization' => $lpj->totalRealization(),
                'balance' => $lpj->balance(),
            ],
            'over_budget_justification' => $lpj->over_budget_justification,
        ];

        return array_replace_recursive($data, $extra);
    }

    public function createVersion(Lpj $lpj, string $type, int $userId, array $extra = []): LpjVersion
    {
        $next = ((int) LpjVersion::query()->where('lpj_id', $lpj->id)->lockForUpdate()->max('version_number')) + 1;
        $previous = LpjVersion::query()->where('lpj_id', $lpj->id)->latest('version_number')->first();
        $snapshot = $this->make($lpj, array_merge(['version_number' => $next, 'published_at' => Carbon::now('UTC')->toISOString()], $extra));

        return LpjVersion::create([
            'lpj_id' => $lpj->id,
            'version_number' => $next,
            'version_type' => $type,
            'previous_version_id' => $previous?->id,
            'snapshot_json' => $snapshot,
            'checksum_sha256' => CanonicalJson::checksum($snapshot),
            'created_by' => $userId,
            'created_at' => now('UTC'),
        ]);
    }
}
