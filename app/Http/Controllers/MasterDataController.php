<?php

namespace App\Http\Controllers;

use App\Domain\Audit\AuditLogger;
use App\Domain\Organization\OrganizationContext;
use App\Models\Activity;
use App\Models\ExpenseCategory;
use App\Models\FiscalYear;
use App\Models\LpjTemplate;
use App\Models\LpjTemplateSection;
use App\Models\MeasurementUnit;
use App\Models\Official;
use App\Models\Program;
use App\Models\Unit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MasterDataController extends Controller
{
    public function index(Request $request, OrganizationContext $context): View
    {
        abort_unless($request->user()->hasPermission('masters.manage') || $request->user()->hasPermission('lpj.view'), 403);
        $organization = $context->current();

        return view('masters.index', [
            'units' => $organization->units()->with('parent')->orderBy('sort_order')->get(),
            'fiscalYears' => $organization->fiscalYears()->orderByDesc('year')->get(),
            'programs' => Program::query()->with(['fiscalYear', 'activities.unit'])->whereHas('fiscalYear', fn ($query) => $query->where('organization_id', $organization->id))->latest()->get(),
            'officials' => Official::query()->with('unit')->where('organization_id', $organization->id)->latest()->get(),
            'templates' => $organization->templates()->with('sections')->latest()->get(),
            'categories' => ExpenseCategory::query()->orderBy('sort_order')->get(),
            'measurementUnits' => MeasurementUnit::query()->orderBy('name')->get(),
            'canManage' => $request->user()->hasPermission('masters.manage'),
        ]);
    }

    public function storeUnit(Request $request, OrganizationContext $context): RedirectResponse
    {
        $this->manage($request);
        $organization = $context->current();
        $data = $request->validate(['code' => ['required', 'string', 'max:30', Rule::unique('units')->where(fn ($query) => $query->where('organization_id', $organization->id))], 'name' => ['required', 'string', 'max:150'], 'parent_id' => ['nullable', 'integer'], 'description' => ['nullable', 'string']]);
        if ($data['parent_id'] ?? null) {
            abort_unless($organization->units()->whereKey($data['parent_id'])->exists(), 422, 'Unit induk tidak berada dalam instansi aktif.');
        }
        Unit::create($data + ['organization_id' => $organization->id, 'is_active' => true]);

        return back()->with('success', 'Unit kerja ditambahkan.');
    }

    public function storeFiscalYear(Request $request, OrganizationContext $context): RedirectResponse
    {
        $this->manage($request);
        $organization = $context->current();
        $data = $request->validate(['year' => ['required', 'integer', 'min:2000', 'max:2200', Rule::unique('fiscal_years')->where(fn ($query) => $query->where('organization_id', $organization->id))], 'starts_on' => ['required', 'date'], 'ends_on' => ['required', 'date', 'after_or_equal:starts_on'], 'status' => ['required', 'in:planned,active,closed']]);
        if ($data['status'] === 'active') {
            FiscalYear::query()->where('organization_id', $organization->id)->update(['status' => 'closed']);
        }
        FiscalYear::create($data + ['organization_id' => $organization->id]);

        return back()->with('success', 'Tahun anggaran ditambahkan.');
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $this->manage($request);
        $data = $request->validate(['code' => ['required', 'string', 'max:50', 'unique:expense_categories,code'], 'name' => ['required', 'string', 'max:150'], 'requires_receipt' => ['nullable', 'boolean']]);
        ExpenseCategory::create($data + ['requires_receipt' => (bool) ($data['requires_receipt'] ?? true), 'is_active' => true]);

        return back()->with('success', 'Kategori biaya ditambahkan.');
    }

    public function storeMeasurementUnit(Request $request): RedirectResponse
    {
        $this->manage($request);
        $data = $request->validate(['code' => ['required', 'string', 'max:30', 'unique:measurement_units,code'], 'name' => ['required', 'string', 'max:80']]);
        MeasurementUnit::create($data + ['is_active' => true]);

        return back()->with('success', 'Satuan ditambahkan.');
    }

    public function storeProgram(Request $request, OrganizationContext $context): RedirectResponse
    {
        $this->manage($request);
        $organization = $context->current();
        $data = $request->validate(['fiscal_year_id' => ['required', 'integer'], 'code' => ['required', 'string', 'max:50'], 'name' => ['required', 'string', 'max:180'], 'description' => ['nullable', 'string']]);
        $fiscalYear = $organization->fiscalYears()->findOrFail($data['fiscal_year_id']);
        $request->validate(['code' => [Rule::unique('programs')->where(fn ($query) => $query->where('fiscal_year_id', $fiscalYear->id))]]);
        Program::create($data + ['fiscal_year_id' => $fiscalYear->id, 'is_active' => true]);

        return back()->with('success', 'Program ditambahkan.');
    }

    public function storeActivity(Request $request, OrganizationContext $context): RedirectResponse
    {
        $this->manage($request);
        $organization = $context->current();
        $data = $request->validate(['program_id' => ['required', 'integer'], 'unit_id' => ['required', 'integer'], 'code' => ['required', 'string', 'max:50'], 'name' => ['required', 'string', 'max:255'], 'description' => ['nullable', 'string'], 'planned_start_date' => ['nullable', 'date'], 'planned_end_date' => ['nullable', 'date', 'after_or_equal:planned_start_date'], 'budget_ceiling' => ['nullable', 'numeric', 'min:0']]);
        $program = Program::query()->whereKey($data['program_id'])->whereHas('fiscalYear', fn ($query) => $query->where('organization_id', $organization->id))->firstOrFail();
        abort_unless($organization->units()->whereKey($data['unit_id'])->exists(), 422, 'Unit kegiatan tidak berada dalam instansi aktif.');
        $request->validate(['code' => [Rule::unique('activities')->where(fn ($query) => $query->where('program_id', $program->id))]]);
        Activity::create($data + ['program_id' => $program->id, 'is_active' => true]);

        return back()->with('success', 'Kegiatan ditambahkan.');
    }

    public function storeOfficial(Request $request, OrganizationContext $context): RedirectResponse
    {
        $this->manage($request);
        $organization = $context->current();
        $data = $request->validate(['unit_id' => ['nullable', 'integer'], 'user_id' => ['nullable', 'exists:users,id'], 'name' => ['required', 'string', 'max:180'], 'employee_number' => ['nullable', 'string', 'max:100'], 'position' => ['required', 'string', 'max:180'], 'valid_from' => ['required', 'date'], 'valid_until' => ['nullable', 'date', 'after_or_equal:valid_from']]);
        if ($data['unit_id'] ?? null) {
            abort_unless($organization->units()->whereKey($data['unit_id'])->exists(), 422, 'Unit pejabat tidak berada dalam instansi aktif.');
        }
        Official::create($data + ['organization_id' => $organization->id, 'is_active' => true]);

        return back()->with('success', 'Pejabat penandatangan ditambahkan.');
    }

    public function storeTemplate(Request $request, OrganizationContext $context): RedirectResponse
    {
        $this->manage($request);
        $data = $request->validate(['name' => ['required', 'string', 'max:180'], 'description' => ['nullable', 'string'], 'is_default' => ['nullable', 'boolean'], 'sections_text' => ['required', 'string', 'max:20000']]);
        $lines = collect(preg_split('/\r\n|\r|\n/', $data['sections_text']))->map(fn ($line) => trim($line))->filter()->values();
        $sections = $lines->map(function (string $line, int $order): array {
            $parts = array_map('trim', explode('|', $line));
            $key = Str::snake($parts[0] ?? '');
            $title = $parts[1] ?? '';
            $fieldType = $parts[2] ?? 'rich_text';
            $required = in_array(strtolower($parts[3] ?? ''), ['1', 'true', 'wajib', 'yes'], true);

            return ['key' => $key, 'title' => $title, 'field_type' => $fieldType, 'is_required' => $required, 'sort_order' => $order + 1];
        });
        if ($sections->contains(fn ($section) => blank($section['key']) || blank($section['title']) || ! in_array($section['field_type'], ['rich_text', 'text', 'date', 'number', 'single_select', 'multi_select', 'upload'], true))) {
            throw ValidationException::withMessages(['sections_text' => 'Format bagian tidak valid. Gunakan key|Judul|rich_text|wajib.']);
        }
        $organization = $context->current();
        DB::transaction(function () use ($organization, $data, $sections): void {
            $version = ((int) $organization->templates()->where('name', $data['name'])->max('version')) + 1;
            if ((bool) ($data['is_default'] ?? false)) {
                $organization->templates()->update(['is_default' => false]);
            }
            $template = LpjTemplate::create(['organization_id' => $organization->id, 'name' => $data['name'], 'description' => $data['description'] ?? null, 'version' => $version, 'is_default' => (bool) ($data['is_default'] ?? false), 'is_active' => true]);
            foreach ($sections as $section) {
                LpjTemplateSection::create($section + ['lpj_template_id' => $template->id]);
            }
        });

        return back()->with('success', 'Template LPJ diterbitkan sebagai versi baru.');
    }

    public function toggle(Request $request, string $type, int $id, OrganizationContext $context, AuditLogger $audit): RedirectResponse
    {
        $this->manage($request);
        $organization = $context->current();
        $record = match ($type) {
            'unit' => $organization->units()->findOrFail($id),
            'program' => Program::query()->whereKey($id)->whereHas('fiscalYear', fn ($query) => $query->where('organization_id', $organization->id))->firstOrFail(),
            'activity' => Activity::query()->whereKey($id)->whereHas('program.fiscalYear', fn ($query) => $query->where('organization_id', $organization->id))->firstOrFail(),
            'category' => ExpenseCategory::query()->findOrFail($id),
            'measurement-unit' => MeasurementUnit::query()->findOrFail($id),
            'official' => Official::query()->where('organization_id', $organization->id)->findOrFail($id),
            'template' => $organization->templates()->findOrFail($id),
            default => abort(404),
        };
        abort_unless(array_key_exists('is_active', $record->getAttributes()), 422, 'Master ini tidak mendukung status aktif/nonaktif.');
        $before = ['is_active' => (bool) $record->is_active];
        $record->update(['is_active' => ! $record->is_active]);
        $audit->record('master.status_changed', $record, $before, ['is_active' => (bool) $record->is_active, 'type' => $type], $request->user()->id);

        return back()->with('success', 'Status master data diperbarui.');
    }

    private function manage(Request $request): void
    {
        abort_unless($request->user()->hasPermission('masters.manage'), 403);
    }
}
