<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\ExpenseCategory;
use App\Models\FiscalYear;
use App\Models\LpjTemplate;
use App\Models\LpjTemplateSection;
use App\Models\MeasurementUnit;
use App\Models\Official;
use App\Models\Organization;
use App\Models\OrganizationSetting;
use App\Models\Permission;
use App\Models\Program;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use App\Models\UserUnitAssignment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $organization = Organization::query()->updateOrCreate(['is_active' => true], [
            'name' => env('ORGANIZATION_NAME', 'Instansi LPJ Demo'),
            'short_name' => env('ORGANIZATION_SHORT_NAME', 'ILPD'),
            'legal_identifier' => 'ORG-DEMO-001',
            'address' => 'Jl. Administrasi No. 1, Indonesia',
            'phone' => '+62 21 555 0101',
            'email' => 'admin@example.test',
            'is_active' => true,
        ]);
        Organization::query()->where('id', '<>', $organization->id)->update(['is_active' => false]);
        OrganizationSetting::query()->updateOrCreate(['organization_id' => $organization->id], [
            'locale' => 'id', 'timezone' => 'Asia/Makassar', 'currency_code' => 'IDR',
            'primary_color' => '#078BD2', 'secondary_color' => '#0756C9',
            'document_footer' => 'Dokumen ini diterbitkan oleh Sistem LPJ.', 'mail_from_name' => $organization->name,
        ]);

        $unitPusat = Unit::query()->updateOrCreate(['organization_id' => $organization->id, 'code' => 'SETJEN'], ['name' => 'Sekretariat Jenderal', 'sort_order' => 1, 'is_active' => true]);
        $unitKeuangan = Unit::query()->updateOrCreate(['organization_id' => $organization->id, 'code' => 'KEU'], ['parent_id' => $unitPusat->id, 'name' => 'Biro Keuangan', 'sort_order' => 2, 'is_active' => true]);
        $fiscalYear = FiscalYear::query()->updateOrCreate(['organization_id' => $organization->id, 'year' => (int) date('Y')], ['starts_on' => date('Y-01-01'), 'ends_on' => date('Y-12-31'), 'status' => 'active']);
        FiscalYear::query()->where('organization_id', $organization->id)->where('id', '<>', $fiscalYear->id)->update(['status' => 'closed']);
        $program = Program::query()->updateOrCreate(['fiscal_year_id' => $fiscalYear->id, 'code' => 'PROG-001'], ['name' => 'Program Penguatan Tata Kelola', 'description' => 'Program demo untuk pengujian alur LPJ.', 'is_active' => true]);
        Activity::query()->updateOrCreate(['program_id' => $program->id, 'code' => 'KEG-001'], ['unit_id' => $unitKeuangan->id, 'name' => 'Lokakarya Penyusunan LPJ', 'planned_start_date' => date('Y-m-d'), 'planned_end_date' => date('Y-m-d', strtotime('+30 days')), 'budget_ceiling' => '25000000.00', 'is_active' => true]);

        foreach ([['code' => 'ATK', 'name' => 'Alat Tulis Kantor', 'requires_receipt' => true], ['code' => 'KONSUMSI', 'name' => 'Konsumsi', 'requires_receipt' => true], ['code' => 'JASA', 'name' => 'Jasa/Layanan', 'requires_receipt' => true], ['code' => 'NON-BUKTI', 'name' => 'Biaya tanpa bukti khusus', 'requires_receipt' => false]] as $category) {
            ExpenseCategory::query()->updateOrCreate(['code' => $category['code']], $category + ['is_active' => true]);
        }
        foreach ([['code' => 'orang', 'name' => 'Orang'], ['code' => 'paket', 'name' => 'Paket'], ['code' => 'hari', 'name' => 'Hari'], ['code' => 'unit', 'name' => 'Unit']] as $measurement) {
            MeasurementUnit::query()->updateOrCreate(['code' => $measurement['code']], $measurement + ['is_active' => true]);
        }

        $template = LpjTemplate::query()->updateOrCreate(['organization_id' => $organization->id, 'name' => 'LPJ Kegiatan Standar', 'version' => 1], ['description' => 'Template LPJ standar instansi.', 'is_default' => true, 'is_active' => true]);
        $sections = [
            ['key' => 'dasar_kegiatan', 'title' => 'Dasar Kegiatan', 'description' => 'Surat tugas atau dasar hukum kegiatan.', 'field_type' => 'rich_text', 'is_required' => true],
            ['key' => 'ringkasan_pelaksanaan', 'title' => 'Ringkasan Pelaksanaan', 'description' => 'Ceritakan pelaksanaan kegiatan.', 'field_type' => 'rich_text', 'is_required' => true],
            ['key' => 'hasil_capaian', 'title' => 'Hasil dan Capaian', 'description' => 'Uraikan hasil yang dicapai.', 'field_type' => 'rich_text', 'is_required' => true],
            ['key' => 'evaluasi', 'title' => 'Evaluasi', 'description' => 'Catatan evaluasi dan pembelajaran.', 'field_type' => 'rich_text', 'is_required' => true],
            ['key' => 'kesimpulan_tindak_lanjut', 'title' => 'Kesimpulan dan Tindak Lanjut', 'description' => 'Kesimpulan serta tindak lanjut.', 'field_type' => 'rich_text', 'is_required' => true],
        ];
        foreach ($sections as $order => $section) {
            LpjTemplateSection::query()->updateOrCreate(['lpj_template_id' => $template->id, 'key' => $section['key']], $section + ['sort_order' => $order + 1]);
        }

        $permissionLabels = ['settings.manage' => 'Kelola pengaturan', 'users.manage' => 'Kelola pengguna', 'roles.manage' => 'Kelola peran', 'masters.manage' => 'Kelola master data', 'lpj.view' => 'Lihat LPJ', 'lpj.create' => 'Buat LPJ', 'lpj.update' => 'Ubah LPJ', 'lpj.submit' => 'Ajukan LPJ', 'lpj.verify' => 'Verifikasi LPJ', 'lpj.approve' => 'Setujui LPJ', 'lpj.archive' => 'Arsipkan LPJ', 'exports.create' => 'Buat ekspor', 'files.download_sensitive' => 'Unduh file sensitif', 'audit.view' => 'Lihat audit log'];
        $permissions = [];
        foreach ($permissionLabels as $name => $label) {
            $permissions[$name] = Permission::query()->updateOrCreate(['name' => $name], ['label' => $label]);
        }
        $roleLabels = ['super_admin' => 'Super Admin', 'admin_instansi' => 'Admin Instansi', 'pembuat' => 'Pembuat LPJ', 'verifikator' => 'Verifikator', 'approver' => 'Approver', 'auditor' => 'Auditor'];
        $rolePermissions = [
            'super_admin' => array_keys($permissionLabels),
            'admin_instansi' => ['settings.manage', 'users.manage', 'roles.manage', 'masters.manage', 'lpj.view', 'lpj.create', 'lpj.update', 'lpj.submit', 'lpj.verify', 'lpj.approve', 'lpj.archive', 'exports.create', 'files.download_sensitive', 'audit.view'],
            'pembuat' => ['lpj.view', 'lpj.create', 'lpj.update', 'lpj.submit', 'exports.create', 'files.download_sensitive'],
            'verifikator' => ['lpj.view', 'lpj.verify', 'exports.create', 'files.download_sensitive', 'audit.view'],
            'approver' => ['lpj.view', 'lpj.approve', 'exports.create', 'files.download_sensitive', 'audit.view'],
            'auditor' => ['lpj.view', 'exports.create', 'files.download_sensitive', 'audit.view'],
        ];
        $roles = [];
        foreach ($roleLabels as $name => $label) {
            $role = Role::query()->updateOrCreate(['name' => $name, 'guard_name' => 'web'], ['label' => $label]);
            $role->permissions()->sync(collect($rolePermissions[$name])->map(fn ($permission) => $permissions[$permission]->id)->all());
            $roles[$name] = $role;
        }

        $password = env('DEMO_PASSWORD', 'password');
        $accounts = [
            ['role' => 'super_admin', 'name' => 'Super Admin Demo', 'email' => env('SUPER_ADMIN_EMAIL', 'superadmin@example.test'), 'unit' => $unitPusat],
            ['role' => 'admin_instansi', 'name' => 'Admin Instansi Demo', 'email' => 'admin@example.test', 'unit' => $unitPusat],
            ['role' => 'pembuat', 'name' => 'Pembuat LPJ Demo', 'email' => 'pembuat@example.test', 'unit' => $unitKeuangan],
            ['role' => 'verifikator', 'name' => 'Verifikator Demo', 'email' => 'verifikator@example.test', 'unit' => $unitKeuangan],
            ['role' => 'approver', 'name' => 'Approver Demo', 'email' => 'approver@example.test', 'unit' => $unitKeuangan],
            ['role' => 'auditor', 'name' => 'Auditor Demo', 'email' => 'auditor@example.test', 'unit' => $unitPusat],
        ];
        foreach ($accounts as $account) {
            $user = User::query()->updateOrCreate(['email' => $account['email']], ['name' => $account['name'], 'password' => Hash::make($password), 'is_active' => true, 'email_verified_at' => now()]);
            DB::table('model_has_roles')->updateOrInsert(['role_id' => $roles[$account['role']]->id, 'model_type' => User::class, 'model_id' => $user->id], []);
            UserUnitAssignment::query()->updateOrCreate(['user_id' => $user->id, 'unit_id' => $account['unit']->id], ['scope' => 'unit', 'is_primary' => true]);
        }
        $approver = User::query()->where('email', 'approver@example.test')->first();
        Official::query()->updateOrCreate(['organization_id' => $organization->id, 'user_id' => $approver?->id, 'position' => 'Pimpinan'], ['unit_id' => $unitKeuangan->id, 'name' => $approver?->name ?: 'Pimpinan Demo', 'employee_number' => 'DEMO-APPROVER', 'valid_from' => date('Y-01-01'), 'is_active' => true]);
    }
}
