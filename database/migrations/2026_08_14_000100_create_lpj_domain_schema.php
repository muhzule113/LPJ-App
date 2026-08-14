<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('files', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->string('disk', 50);
            $table->string('path', 500)->unique();
            $table->string('original_name', 255);
            $table->string('mime_type', 100);
            $table->string('extension', 20);
            $table->unsignedBigInteger('size_bytes');
            $table->char('sha256', 64)->index();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->string('scan_status', 20)->default('pending')->index();
            $table->dateTime('scanned_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->foreign('avatar_file_id', 'users_avatar_file_id_foreign')->references('id')->on('files')->nullOnDelete();
        });

        Schema::create('organizations', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->string('name', 180);
            $table->string('short_name', 50)->nullable();
            $table->string('legal_identifier', 100)->nullable();
            $table->text('address')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 180)->nullable();
            $table->string('website')->nullable();
            $table->foreignId('logo_file_id')->nullable()->constrained('files')->restrictOnDelete();
            $table->foreignId('letterhead_file_id')->nullable()->constrained('files')->restrictOnDelete();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('organization_settings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('locale', 10)->default('id');
            $table->string('timezone', 64)->default('Asia/Jakarta');
            $table->char('currency_code', 3)->default('IDR');
            $table->char('primary_color', 7)->default('#078BD2');
            $table->char('secondary_color', 7)->default('#0756C9');
            $table->text('document_footer')->nullable();
            $table->string('mail_from_name', 180)->nullable();
            $table->json('settings_json')->nullable();
            $table->timestamps();
        });

        Schema::create('units', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('units')->restrictOnDelete();
            $table->string('code', 30);
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['organization_id', 'code']);
            $table->index(['organization_id', 'is_active']);
            $table->index(['parent_id', 'sort_order']);
        });

        Schema::create('fiscal_years', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('status', 20)->default('planned')->index();
            $table->timestamps();
            $table->unique(['organization_id', 'year']);
        });

        Schema::create('programs', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('fiscal_year_id')->constrained()->cascadeOnDelete();
            $table->string('code', 50);
            $table->string('name', 180);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['fiscal_year_id', 'code']);
            $table->index(['fiscal_year_id', 'is_active']);
        });

        Schema::create('activities', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('program_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained()->restrictOnDelete();
            $table->string('code', 50);
            $table->string('name', 255);
            $table->text('description')->nullable();
            $table->date('planned_start_date')->nullable();
            $table->date('planned_end_date')->nullable();
            $table->decimal('budget_ceiling', 18, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['program_id', 'code']);
            $table->index(['unit_id', 'planned_start_date']);
        });

        Schema::create('expense_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->boolean('requires_receipt')->default(true);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('measurement_units', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 80);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('officials', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 180);
            $table->string('employee_number', 100)->nullable();
            $table->string('position', 180);
            $table->date('valid_from');
            $table->date('valid_until')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['organization_id', 'is_active', 'valid_from']);
        });

        Schema::create('document_number_sequences', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('document_type', 50);
            $table->unsignedSmallInteger('fiscal_year');
            $table->string('prefix_pattern', 255);
            $table->unsignedBigInteger('last_number')->default(0);
            $table->timestamps();
            $table->unique(['organization_id', 'unit_id', 'document_type', 'fiscal_year'], 'document_sequences_unique');
        });

        Schema::create('roles', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 80);
            $table->string('guard_name', 80)->default('web');
            $table->string('label', 120);
            $table->timestamps();
            $table->unique(['name', 'guard_name']);
        });

        Schema::create('permissions', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('label', 150);
            $table->timestamps();
        });

        Schema::create('model_has_roles', function (Blueprint $table): void {
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->string('model_type', 120);
            $table->unsignedBigInteger('model_id');
            $table->primary(['role_id', 'model_id', 'model_type']);
            $table->index(['model_id', 'model_type']);
        });

        Schema::create('role_has_permissions', function (Blueprint $table): void {
            $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->primary(['permission_id', 'role_id']);
        });

        Schema::create('model_has_permissions', function (Blueprint $table): void {
            $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $table->string('model_type', 120);
            $table->unsignedBigInteger('model_id');
            $table->primary(['permission_id', 'model_id', 'model_type']);
            $table->index(['model_id', 'model_type']);
        });

        Schema::create('user_unit_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->string('scope', 20)->default('unit');
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
            $table->unique(['user_id', 'unit_id']);
        });

        Schema::create('lpj_templates', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('name', 180);
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('version')->default(1);
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['organization_id', 'name', 'version']);
        });

        Schema::create('lpj_template_sections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lpj_template_id')->constrained()->cascadeOnDelete();
            $table->string('key', 80);
            $table->string('title', 180);
            $table->text('description')->nullable();
            $table->string('field_type', 30)->default('rich_text');
            $table->json('options_json')->nullable();
            $table->json('validation_json')->nullable();
            $table->boolean('is_required')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['lpj_template_id', 'key']);
        });

        Schema::create('lpjs', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->foreignId('unit_id')->constrained()->restrictOnDelete();
            $table->foreignId('fiscal_year_id')->constrained()->restrictOnDelete();
            $table->foreignId('activity_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('lpj_template_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('responsible_user_id')->constrained('users')->restrictOnDelete();
            $table->string('draft_number', 50)->unique();
            $table->string('official_number', 100)->nullable()->unique();
            $table->string('title', 255);
            $table->string('location', 255)->nullable();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->unsignedInteger('participant_count')->nullable();
            $table->string('status', 40)->default('draft')->index();
            $table->unsignedSmallInteger('revision_number')->default(0);
            $table->unsignedInteger('lock_version')->default(1);
            $table->text('over_budget_justification')->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->dateTime('verified_at')->nullable();
            $table->dateTime('approved_at')->nullable();
            $table->dateTime('archived_at')->nullable();
            $table->unsignedBigInteger('approved_version_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['unit_id', 'fiscal_year_id', 'status']);
            $table->index(['created_by', 'status']);
        });

        Schema::create('lpj_sections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lpj_id')->constrained()->cascadeOnDelete();
            $table->foreignId('template_section_id')->nullable()->constrained('lpj_template_sections')->nullOnDelete();
            $table->string('section_key', 80);
            $table->string('title', 180);
            $table->string('field_type', 30);
            $table->json('content_json')->nullable();
            $table->boolean('is_required')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->json('template_snapshot_json')->nullable();
            $table->timestamps();
            $table->unique(['lpj_id', 'section_key']);
        });

        Schema::create('lpj_budget_items', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('lpj_id')->constrained()->cascadeOnDelete();
            $table->foreignId('expense_category_id')->constrained()->restrictOnDelete();
            $table->foreignId('measurement_unit_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('code', 50)->nullable();
            $table->string('description', 500);
            $table->decimal('volume', 14, 2);
            $table->decimal('unit_price', 18, 2);
            $table->decimal('budgeted_amount', 18, 2);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['lpj_id', 'expense_category_id', 'sort_order']);
        });

        Schema::create('lpj_transactions', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('lpj_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lpj_budget_item_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('expense_category_id')->constrained()->restrictOnDelete();
            $table->date('transaction_date');
            $table->string('receipt_number', 100)->nullable();
            $table->string('payee_name', 180);
            $table->string('description', 500);
            $table->decimal('gross_amount', 18, 2);
            $table->decimal('tax_amount', 18, 2)->default(0);
            $table->decimal('other_deduction', 18, 2)->default(0);
            $table->decimal('net_amount', 18, 2);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['lpj_id', 'transaction_date']);
            $table->index('lpj_budget_item_id');
            $table->index('expense_category_id');
        });

        Schema::create('transaction_files', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lpj_transaction_id')->constrained()->cascadeOnDelete();
            $table->foreignId('file_id')->constrained()->restrictOnDelete();
            $table->string('file_role', 20)->default('receipt');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['lpj_transaction_id', 'file_id']);
        });

        Schema::create('lpj_attachments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lpj_id')->constrained()->cascadeOnDelete();
            $table->foreignId('file_id')->constrained()->restrictOnDelete();
            $table->string('category', 80);
            $table->string('title', 255);
            $table->text('description')->nullable();
            $table->boolean('is_required')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['lpj_id', 'file_id']);
        });

        Schema::create('lpj_documentations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lpj_id')->constrained()->cascadeOnDelete();
            $table->foreignId('file_id')->constrained()->restrictOnDelete();
            $table->string('caption', 255);
            $table->dateTime('taken_at')->nullable();
            $table->string('location', 255)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['lpj_id', 'file_id']);
        });

        Schema::create('approval_cycles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lpj_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('cycle_number');
            $table->foreignId('started_by')->constrained('users')->restrictOnDelete();
            $table->dateTime('started_at');
            $table->dateTime('completed_at')->nullable();
            $table->string('outcome', 20)->nullable();
            $table->timestamps();
            $table->unique(['lpj_id', 'cycle_number']);
        });

        Schema::create('approval_steps', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('approval_cycle_id')->constrained()->cascadeOnDelete();
            $table->string('step_type', 20);
            $table->unsignedSmallInteger('sequence');
            $table->foreignId('assigned_to')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('acted_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('status', 20)->default('pending');
            $table->text('decision_note')->nullable();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('acted_at')->nullable();
            $table->timestamps();
            $table->unique(['approval_cycle_id', 'sequence']);
        });

        Schema::create('review_findings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('approval_step_id')->constrained()->cascadeOnDelete();
            $table->string('finding_type', 80);
            $table->string('reference_type', 80)->nullable();
            $table->char('reference_public_id', 26)->nullable();
            $table->text('message');
            $table->string('severity', 20)->default('error');
            $table->boolean('is_resolved')->default(false);
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('resolved_at')->nullable();
            $table->text('resolution_note')->nullable();
            $table->timestamps();
        });

        Schema::create('lpj_status_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lpj_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40);
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approval_cycle_id')->nullable()->constrained()->nullOnDelete();
            $table->text('reason')->nullable();
            $table->json('metadata_json')->nullable();
            $table->dateTime('occurred_at');
            $table->timestamps();
            $table->index(['lpj_id', 'occurred_at']);
        });

        Schema::create('lpj_versions', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('lpj_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('version_number');
            $table->string('version_type', 20);
            $table->foreignId('previous_version_id')->nullable()->constrained('lpj_versions')->restrictOnDelete();
            $table->json('snapshot_json');
            $table->char('checksum_sha256', 64)->unique();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at');
            $table->unique(['lpj_id', 'version_number']);
        });

        Schema::table('lpjs', function (Blueprint $table): void {
            $table->foreign('approved_version_id', 'lpjs_approved_version_id_foreign')->references('id')->on('lpj_versions')->nullOnDelete();
        });

        Schema::create('document_exports', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('lpj_version_id')->constrained()->cascadeOnDelete();
            $table->string('format', 10);
            $table->string('status', 20)->default('queued')->index();
            $table->foreignId('file_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->char('idempotency_key', 64)->unique();
            $table->string('error_code', 80)->nullable();
            $table->text('error_message')->nullable();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->timestamps();
            $table->index(['lpj_version_id', 'format', 'status']);
        });

        Schema::create('verification_tokens', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lpj_version_id')->unique()->constrained()->cascadeOnDelete();
            $table->char('token_hash', 64)->unique();
            $table->boolean('is_active')->default(true)->index();
            $table->dateTime('issued_at');
            $table->dateTime('revoked_at')->nullable();
            $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('revocation_reason')->nullable();
            $table->dateTime('last_accessed_at')->nullable();
            $table->unsignedBigInteger('access_count')->default(0);
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->string('notifiable_type');
            $table->unsignedBigInteger('notifiable_id');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['notifiable_type', 'notifiable_id', 'read_at']);
        });

        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->uuid('request_id')->index();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 100)->index();
            $table->string('auditable_type', 120)->nullable();
            $table->unsignedBigInteger('auditable_id')->nullable();
            $table->json('before_json')->nullable();
            $table->json('after_json')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->dateTime('occurred_at')->index();
            $table->index(['auditable_type', 'auditable_id', 'occurred_at']);
            $table->index(['actor_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        foreach ([
            'audit_logs', 'notifications', 'verification_tokens', 'document_exports', 'lpj_versions',
            'lpj_status_histories', 'review_findings', 'approval_steps', 'approval_cycles',
            'lpj_documentations', 'lpj_attachments', 'transaction_files', 'lpj_transactions',
            'lpj_budget_items', 'lpj_sections', 'lpjs', 'lpj_template_sections', 'lpj_templates',
            'user_unit_assignments', 'model_has_permissions', 'role_has_permissions', 'model_has_roles',
            'permissions', 'roles', 'document_number_sequences', 'officials', 'measurement_units',
            'expense_categories', 'activities', 'programs', 'fiscal_years', 'units',
            'organization_settings', 'organizations', 'files',
        ] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', function (Blueprint $table): void {
            $table->dropForeign('users_avatar_file_id_foreign');
        });
        Schema::enableForeignKeyConstraints();
    }
};
