<?php

namespace Tests\Feature;

use App\Enums\LpjStatus;
use App\Models\ApprovalCycle;
use App\Models\DocumentExport;
use App\Models\ExpenseCategory;
use App\Models\FiscalYear;
use App\Models\Lpj;
use App\Models\LpjTransaction;
use App\Models\Unit;
use App\Models\User;
use App\Models\VerificationToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LpjWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('local');
    }

    public function test_create_submit_verify_approve_and_export_flow(): void
    {
        $creator = User::where('email', 'pembuat@example.test')->firstOrFail();
        $verifier = User::where('email', 'verifikator@example.test')->firstOrFail();
        $approver = User::where('email', 'approver@example.test')->firstOrFail();
        $unit = Unit::where('code', 'KEU')->firstOrFail();
        $year = FiscalYear::where('status', 'active')->firstOrFail();
        $category = ExpenseCategory::where('code', 'ATK')->firstOrFail();

        $this->actingAs($creator)->post(route('lpj.store'), [
            'unit_id' => $unit->id, 'fiscal_year_id' => $year->id, 'title' => 'Lokakarya Validasi LPJ',
            'starts_at' => now()->subDay()->format('Y-m-d H:i:s'), 'ends_at' => now()->addDay()->format('Y-m-d H:i:s'),
            'location' => 'Ruang Rapat', 'participant_count' => 20,
        ])->assertRedirect();
        $lpj = Lpj::latest('id')->firstOrFail();

        $this->actingAs($creator)->post(route('lpj.budget.store', $lpj), ['expense_category_id' => $category->id, 'description' => 'Paket ATK', 'volume' => '2', 'unit_price' => '1250000'])->assertRedirect();
        $this->actingAs($creator)->post(route('lpj.transactions.store', $lpj), ['expense_category_id' => $category->id, 'transaction_date' => now()->format('Y-m-d'), 'receipt_number' => 'KWT-001', 'payee_name' => 'Vendor Demo', 'description' => 'Pembelian ATK', 'gross_amount' => '2000000', 'tax_amount' => '100000', 'other_deduction' => '0'])->assertRedirect();
        $transaction = LpjTransaction::latest('id')->firstOrFail();
        $this->actingAs($creator)->post(route('lpj.transactions.files.store', [$lpj, $transaction]), ['file' => UploadedFile::fake()->createWithContent('receipt.pdf', "%PDF-1.4\nreceipt")])->assertRedirect();
        foreach ($lpj->fresh('sections')->sections as $section) {
            $this->actingAs($creator)->post(route('lpj.sections.update', [$lpj, $section->section_key]), ['value' => '<p>Isi '.$section->title.' yang telah disanitasi.</p>'])->assertRedirect();
        }

        $this->actingAs($creator)->post(route('lpj.submit', $lpj))->assertRedirect();
        $this->assertDatabaseHas('lpjs', ['id' => $lpj->id, 'status' => LpjStatus::Submitted->value]);

        $this->actingAs($verifier)->post(route('lpj.verify.start', $lpj->fresh()))->assertRedirect();
        $this->actingAs($verifier)->post(route('lpj.verify.decide', $lpj->fresh()), ['decision' => 'verify', 'note' => 'Dokumen lengkap'])->assertRedirect();
        $this->assertDatabaseHas('lpjs', ['id' => $lpj->id, 'status' => LpjStatus::PendingApproval->value]);

        $this->actingAs($approver)->post(route('lpj.approve.decide', $lpj->fresh()), ['decision' => 'approve', 'note' => 'Disetujui'])->assertRedirect();
        $approved = $lpj->fresh();
        $this->assertSame(LpjStatus::Approved, $approved->status);
        $this->assertNotNull($approved->official_number);
        $this->assertNotNull($approved->approved_version_id);
        $this->assertSame(2, DocumentExport::where('status', 'completed')->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'lpj.approved']);
        $this->assertNotEmpty($approved->approvedVersion->snapshot_json['verification_qr_svg'] ?? null);
        $this->actingAs($approver)->get(route('exports.download', DocumentExport::where('format', 'pdf')->firstOrFail()))->assertOk();
        $rawToken = 'public-verification-smoke-token';
        VerificationToken::where('lpj_version_id', $approved->approvedVersion->id)->firstOrFail()->update(['token_hash' => hash('sha256', $rawToken)]);
        $this->get(route('verification.show', $rawToken))->assertOk()->assertSee('Dokumen valid dan QR aktif')->assertDontSee('financial_totals')->assertDontSee('Rp');
        $this->actingAs($creator)->post(route('lpj.duplicate', $approved))->assertRedirect();
        $copy = Lpj::latest('id')->firstOrFail();
        $this->assertNotSame($approved->id, $copy->id);
        $this->assertCount(1, $copy->budgetItems);
        $this->assertSame($copy->id, $copy->budgetItems->first()->lpj_id);

        $csvResponse = $this->actingAs($creator)->get(route('lpj.results.export', ['status' => 'approved', 'q' => 'Lokakarya']));
        $csvResponse->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('Lokakarya Validasi LPJ', $csvResponse->streamedContent());
        $this->assertDatabaseHas('audit_logs', ['action' => 'search.exported']);
    }

    public function test_separation_of_duties_and_private_file_policy_are_enforced(): void
    {
        $creator = User::where('email', 'pembuat@example.test')->firstOrFail();
        $unit = Unit::where('code', 'KEU')->firstOrFail();
        $year = FiscalYear::where('status', 'active')->firstOrFail();
        $this->actingAs($creator)->post(route('lpj.store'), ['unit_id' => $unit->id, 'fiscal_year_id' => $year->id, 'title' => 'LPJ Akses', 'starts_at' => now()->format('Y-m-d H:i:s'), 'ends_at' => now()->addDay()->format('Y-m-d H:i:s')]);
        $lpj = Lpj::latest('id')->firstOrFail();
        $this->actingAs($creator)->post(route('lpj.verify.start', $lpj))->assertForbidden();
        $auditor = User::where('email', 'auditor@example.test')->firstOrFail();
        $this->actingAs($auditor)->get(route('lpj.show', $lpj))->assertForbidden();
    }

    public function test_revision_creates_a_new_cycle_and_uses_it_for_verification(): void
    {
        $creator = User::where('email', 'pembuat@example.test')->firstOrFail();
        $verifier = User::where('email', 'verifikator@example.test')->firstOrFail();
        $unit = Unit::where('code', 'KEU')->firstOrFail();
        $year = FiscalYear::where('status', 'active')->firstOrFail();
        $category = ExpenseCategory::where('code', 'ATK')->firstOrFail();

        $this->actingAs($creator)->post(route('lpj.store'), [
            'unit_id' => $unit->id, 'fiscal_year_id' => $year->id, 'title' => 'LPJ Revisi',
            'starts_at' => now()->subDay()->format('Y-m-d H:i:s'), 'ends_at' => now()->addDay()->format('Y-m-d H:i:s'),
        ])->assertRedirect();
        $lpj = Lpj::latest('id')->firstOrFail();
        $this->actingAs($creator)->post(route('lpj.budget.store', $lpj), ['expense_category_id' => $category->id, 'description' => 'Paket revisi', 'volume' => '1', 'unit_price' => '100000'])->assertRedirect();
        $this->actingAs($creator)->post(route('lpj.transactions.store', $lpj), ['expense_category_id' => $category->id, 'transaction_date' => now()->format('Y-m-d'), 'payee_name' => 'Vendor Revisi', 'description' => 'Bukti revisi', 'gross_amount' => '100000'])->assertRedirect();
        $transaction = LpjTransaction::latest('id')->firstOrFail();
        $this->actingAs($creator)->post(route('lpj.transactions.files.store', [$lpj, $transaction]), ['file' => UploadedFile::fake()->createWithContent('revision.pdf', "%PDF-1.4\nrevision")])->assertRedirect();
        foreach ($lpj->fresh('sections')->sections as $section) {
            $this->actingAs($creator)->post(route('lpj.sections.update', [$lpj, $section->section_key]), ['value' => 'Isi '.$section->title])->assertRedirect();
        }

        $this->actingAs($creator)->post(route('lpj.submit', $lpj))->assertRedirect();
        $this->actingAs($verifier)->post(route('lpj.verify.start', $lpj->fresh()))->assertRedirect();
        $this->actingAs($verifier)->post(route('lpj.verify.decide', $lpj->fresh()), ['decision' => 'revision', 'note' => 'Perlu perbaikan', 'findings' => [['message' => 'Tambahkan rincian peserta.']]])->assertRedirect();
        $this->assertDatabaseHas('lpjs', ['id' => $lpj->id, 'status' => LpjStatus::RevisionRequired->value]);

        $this->actingAs($creator)->post(route('lpj.submit', $lpj->fresh()))->assertRedirect();
        $this->assertDatabaseHas('approval_cycles', ['lpj_id' => $lpj->id, 'cycle_number' => 2]);
        $this->actingAs($verifier)->post(route('lpj.verify.start', $lpj->fresh()))->assertRedirect();
        $secondCycle = ApprovalCycle::query()->where('lpj_id', $lpj->id)->where('cycle_number', 2)->firstOrFail();
        $this->assertDatabaseHas('approval_steps', ['approval_cycle_id' => $secondCycle->id, 'step_type' => 'verification', 'status' => 'in_progress']);
    }

    public function test_budget_csv_preview_validates_rows_and_commits_server_calculated_subtotals(): void
    {
        $creator = User::where('email', 'pembuat@example.test')->firstOrFail();
        $unit = Unit::where('code', 'KEU')->firstOrFail();
        $year = FiscalYear::where('status', 'active')->firstOrFail();
        $this->actingAs($creator)->post(route('lpj.store'), [
            'unit_id' => $unit->id,
            'fiscal_year_id' => $year->id,
            'title' => 'LPJ Impor Anggaran',
            'starts_at' => now()->format('Y-m-d H:i:s'),
            'ends_at' => now()->addDay()->format('Y-m-d H:i:s'),
        ])->assertRedirect();
        $lpj = Lpj::latest('id')->firstOrFail();

        $csv = "Kode,Kategori,Uraian,Volume,Satuan,Harga Satuan\nIMP-01,ATK,Paket impor,2,paket,1250000\n";
        $this->actingAs($creator)
            ->post(route('lpj.budget-import.preview', $lpj), ['file' => UploadedFile::fake()->createWithContent('budget.csv', $csv)])
            ->assertOk()
            ->assertSee('Paket impor')
            ->assertSee('Commit 1 item');

        $this->actingAs($creator)->post(route('lpj.budget-import.commit', $lpj))->assertRedirect();
        $this->assertDatabaseHas('lpj_budget_items', ['lpj_id' => $lpj->id, 'description' => 'Paket impor', 'budgeted_amount' => '2500000.00']);
    }
}
