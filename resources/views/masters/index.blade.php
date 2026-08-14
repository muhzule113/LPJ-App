@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div>
        <p class="text-sm font-medium text-sky-700">Konfigurasi</p>
        <h2 class="mt-1 text-3xl font-bold">Master data</h2>
        <p class="mt-2 text-sm text-slate-500">Record yang sudah dipakai dinonaktifkan, bukan dihapus permanen.</p>
    </div>

    @if ($canManage)
        <div class="grid gap-6 xl:grid-cols-2">
            <x-card class="p-6">
                <h3 class="text-lg font-bold">Tambah unit kerja</h3>
                <form method="POST" action="{{ route('masters.units.store') }}" class="mt-4 grid gap-3 sm:grid-cols-2">
                    @csrf
                    <label class="text-sm font-semibold">Kode <span class="font-normal text-slate-500">Wajib</span><input name="code" required class="mt-1 h-10 w-full rounded-xl border border-slate-300 px-3"></label>
                    <label class="text-sm font-semibold">Nama unit <span class="font-normal text-slate-500">Wajib</span><input name="name" required class="mt-1 h-10 w-full rounded-xl border border-slate-300 px-3"></label>
                    <label class="text-sm font-semibold sm:col-span-2">Unit induk<select name="parent_id" class="mt-1 h-10 w-full rounded-xl border border-slate-300 px-3"><option value="">Tanpa induk</option>@foreach ($units as $unit)<option value="{{ $unit->id }}">{{ $unit->name }}</option>@endforeach</select></label>
                    <x-button>Tambah unit</x-button>
                </form>
            </x-card>

            <x-card class="p-6">
                <h3 class="text-lg font-bold">Tambah tahun anggaran</h3>
                <form method="POST" action="{{ route('masters.fiscal-years.store') }}" class="mt-4 grid gap-3 sm:grid-cols-2">
                    @csrf
                    <label class="text-sm font-semibold">Tahun <input name="year" type="number" min="2000" max="2200" required class="mt-1 h-10 w-full rounded-xl border border-slate-300 px-3"></label>
                    <label class="text-sm font-semibold">Status<select name="status" class="mt-1 h-10 w-full rounded-xl border border-slate-300 px-3"><option value="planned">Direncanakan</option><option value="active">Aktif</option><option value="closed">Ditutup</option></select></label>
                    <label class="text-sm font-semibold">Mulai <input name="starts_on" type="date" required class="mt-1 h-10 w-full rounded-xl border border-slate-300 px-3"></label>
                    <label class="text-sm font-semibold">Selesai <input name="ends_on" type="date" required class="mt-1 h-10 w-full rounded-xl border border-slate-300 px-3"></label>
                    <x-button>Tambah tahun</x-button>
                </form>
            </x-card>

            <x-card class="p-6">
                <h3 class="text-lg font-bold">Program</h3>
                <form method="POST" action="{{ route('masters.programs.store') }}" class="mt-4 grid gap-3 sm:grid-cols-2">
                    @csrf
                    <label class="text-sm font-semibold">Tahun anggaran<select name="fiscal_year_id" required class="mt-1 h-10 w-full rounded-xl border border-slate-300 px-3">@foreach ($fiscalYears as $year)<option value="{{ $year->id }}">{{ $year->year }}</option>@endforeach</select></label>
                    <label class="text-sm font-semibold">Kode <input name="code" required class="mt-1 h-10 w-full rounded-xl border border-slate-300 px-3"></label>
                    <label class="text-sm font-semibold sm:col-span-2">Nama program <input name="name" required class="mt-1 h-10 w-full rounded-xl border border-slate-300 px-3"></label>
                    <x-button>Tambah program</x-button>
                </form>
            </x-card>

            <x-card class="p-6">
                <h3 class="text-lg font-bold">Kegiatan</h3>
                <form method="POST" action="{{ route('masters.activities.store') }}" class="mt-4 grid gap-3 sm:grid-cols-2">
                    @csrf
                    <label class="text-sm font-semibold">Program<select name="program_id" required class="mt-1 h-10 w-full rounded-xl border border-slate-300 px-3">@foreach ($programs as $program)<option value="{{ $program->id }}">{{ $program->fiscalYear->year }} · {{ $program->code }} · {{ $program->name }}</option>@endforeach</select></label>
                    <label class="text-sm font-semibold">Unit<select name="unit_id" required class="mt-1 h-10 w-full rounded-xl border border-slate-300 px-3">@foreach ($units as $unit)<option value="{{ $unit->id }}">{{ $unit->code }} · {{ $unit->name }}</option>@endforeach</select></label>
                    <label class="text-sm font-semibold">Kode <input name="code" required class="mt-1 h-10 w-full rounded-xl border border-slate-300 px-3"></label>
                    <label class="text-sm font-semibold">Nama kegiatan <input name="name" required class="mt-1 h-10 w-full rounded-xl border border-slate-300 px-3"></label>
                    <label class="text-sm font-semibold">Mulai <input name="planned_start_date" type="date" class="mt-1 h-10 w-full rounded-xl border border-slate-300 px-3"></label>
                    <label class="text-sm font-semibold">Selesai <input name="planned_end_date" type="date" class="mt-1 h-10 w-full rounded-xl border border-slate-300 px-3"></label>
                    <label class="text-sm font-semibold">Plafon anggaran <input name="budget_ceiling" inputmode="decimal" class="mt-1 h-10 w-full rounded-xl border border-slate-300 px-3"></label>
                    <x-button>Tambah kegiatan</x-button>
                </form>
            </x-card>

            <x-card class="p-6">
                <h3 class="text-lg font-bold">Kategori biaya & satuan</h3>
                <form method="POST" action="{{ route('masters.categories.store') }}" class="mt-4 flex flex-wrap gap-3">@csrf<input name="code" placeholder="Kode kategori" required class="h-10 rounded-xl border border-slate-300 px-3"><input name="name" placeholder="Nama kategori" required class="h-10 min-w-48 flex-1 rounded-xl border border-slate-300 px-3"><label class="flex items-center gap-2 text-sm"><input type="checkbox" name="requires_receipt" value="1" checked> Wajib bukti</label><x-button>Tambah kategori</x-button></form>
                <form method="POST" action="{{ route('masters.measurement-units.store') }}" class="mt-4 flex flex-wrap gap-3">@csrf<input name="code" placeholder="Kode satuan" required class="h-10 rounded-xl border border-slate-300 px-3"><input name="name" placeholder="Nama satuan" required class="h-10 min-w-48 flex-1 rounded-xl border border-slate-300 px-3"><x-button variant="outline">Tambah satuan</x-button></form>
            </x-card>

            <x-card class="p-6">
                <h3 class="text-lg font-bold">Pejabat penandatangan</h3>
                <form method="POST" action="{{ route('masters.officials.store') }}" class="mt-4 grid gap-3 sm:grid-cols-2">
                    @csrf
                    <label class="text-sm font-semibold">Nama <input name="name" required class="mt-1 h-10 w-full rounded-xl border border-slate-300 px-3"></label>
                    <label class="text-sm font-semibold">Jabatan <input name="position" required class="mt-1 h-10 w-full rounded-xl border border-slate-300 px-3"></label>
                    <label class="text-sm font-semibold">Unit<select name="unit_id" class="mt-1 h-10 w-full rounded-xl border border-slate-300 px-3"><option value="">Semua unit</option>@foreach ($units as $unit)<option value="{{ $unit->id }}">{{ $unit->name }}</option>@endforeach</select></label>
                    <label class="text-sm font-semibold">NIP/identitas<input name="employee_number" class="mt-1 h-10 w-full rounded-xl border border-slate-300 px-3"></label>
                    <label class="text-sm font-semibold">Berlaku mulai<input name="valid_from" type="date" required class="mt-1 h-10 w-full rounded-xl border border-slate-300 px-3"></label>
                    <label class="text-sm font-semibold">Berlaku sampai<input name="valid_until" type="date" class="mt-1 h-10 w-full rounded-xl border border-slate-300 px-3"></label>
                    <x-button>Tambah pejabat</x-button>
                </form>
            </x-card>

            <x-card class="p-6 xl:col-span-2">
                <h3 class="text-lg font-bold">Template bagian LPJ</h3>
                <p class="mt-1 text-sm text-slate-500">Satu baris per bagian: <code>key|Judul|field_type|wajib</code>. Versi baru hanya berlaku untuk LPJ yang dibuat setelah publikasi.</p>
                <form method="POST" action="{{ route('masters.templates.store') }}" class="mt-4 grid gap-3 lg:grid-cols-3">
                    @csrf
                    <label class="text-sm font-semibold">Nama template<input name="name" required class="mt-1 h-10 w-full rounded-xl border border-slate-300 px-3"></label>
                    <label class="flex items-center gap-2 pt-6 text-sm font-semibold"><input type="checkbox" name="is_default" value="1"> Jadikan default</label>
                    <label class="text-sm font-semibold lg:col-span-3">Deskripsi<textarea name="description" rows="2" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2"></textarea></label>
                    <label class="text-sm font-semibold lg:col-span-3">Daftar bagian<textarea name="sections_text" rows="5" required class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2">dasar_kegiatan|Dasar Kegiatan|rich_text|wajib
ringkasan_pelaksanaan|Ringkasan Pelaksanaan|rich_text|wajib
hasil_capaian|Hasil dan Capaian|rich_text|wajib
evaluasi|Evaluasi|rich_text|wajib
kesimpulan_tindak_lanjut|Kesimpulan dan Tindak Lanjut|rich_text|wajib</textarea></label>
                    <x-button>Terbitkan versi template</x-button>
                </form>
            </x-card>
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-2">
        <x-card class="p-6"><h3 class="text-lg font-bold">Unit kerja</h3><div class="mt-4 space-y-2">@forelse ($units as $unit)<div class="flex justify-between gap-3 rounded-xl bg-slate-50 px-4 py-3 text-sm"><span>{{ $unit->code }} · {{ $unit->name }}</span><span class="flex items-center gap-2 text-slate-500">{{ $unit->is_active ? 'Aktif' : 'Nonaktif' }}@if($canManage)<form method="POST" action="{{ route('masters.toggle', ['type' => 'unit', 'id' => $unit->id]) }}">@csrf<button type="submit" class="font-semibold text-sky-700">{{ $unit->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>@endif</span></div>@empty<p class="text-sm text-slate-500">Belum ada unit.</p>@endforelse</div></x-card>
        <x-card class="p-6"><h3 class="text-lg font-bold">Tahun anggaran</h3><div class="mt-4 space-y-2">@forelse ($fiscalYears as $year)<div class="flex justify-between gap-3 rounded-xl bg-slate-50 px-4 py-3 text-sm"><span>{{ $year->year }}</span><span class="font-semibold">{{ ucfirst($year->status) }}</span></div>@empty<p class="text-sm text-slate-500">Belum ada tahun anggaran.</p>@endforelse</div></x-card>
        <x-card class="p-6"><h3 class="text-lg font-bold">Program & kegiatan</h3><div class="mt-4 space-y-4">@forelse ($programs as $program)<div class="rounded-xl bg-slate-50 p-4"><div class="flex justify-between gap-3"><p class="font-semibold">{{ $program->code }} · {{ $program->name }} <span class="text-xs font-normal text-slate-500">({{ $program->fiscalYear->year }})</span></p>@if($canManage)<form method="POST" action="{{ route('masters.toggle', ['type' => 'program', 'id' => $program->id]) }}">@csrf<button type="submit" class="text-xs font-semibold text-sky-700">{{ $program->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>@endif</div><ul class="mt-2 space-y-1 text-sm text-slate-600">@forelse ($program->activities as $activity)<li class="flex justify-between gap-3"><span>{{ $activity->code }} · {{ $activity->name }} — {{ $activity->unit->name }}</span>@if($canManage)<form method="POST" action="{{ route('masters.toggle', ['type' => 'activity', 'id' => $activity->id]) }}">@csrf<button type="submit" class="font-semibold text-sky-700">{{ $activity->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>@endif</li>@empty<li>Belum ada kegiatan.</li>@endforelse</ul></div>@empty<p class="text-sm text-slate-500">Belum ada program.</p>@endforelse</div></x-card>
        <x-card class="p-6"><h3 class="text-lg font-bold">Pejabat</h3><div class="mt-4 space-y-2">@forelse ($officials as $official)<div class="flex justify-between gap-3 rounded-xl bg-slate-50 px-4 py-3 text-sm"><span>{{ $official->name }} · {{ $official->position }}<span class="block text-xs text-slate-500">{{ $official->unit?->code ?: 'Instansi' }}</span></span>@if($canManage)<form method="POST" action="{{ route('masters.toggle', ['type' => 'official', 'id' => $official->id]) }}">@csrf<button type="submit" class="text-xs font-semibold text-sky-700">{{ $official->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>@endif</div>@empty<p class="text-sm text-slate-500">Belum ada pejabat.</p>@endforelse</div></x-card>
        <x-card class="p-6 lg:col-span-2"><h3 class="text-lg font-bold">Template aktif</h3><div class="mt-4 grid gap-4 md:grid-cols-2">@forelse ($templates as $template)<div class="rounded-xl border border-slate-200 p-4"><div class="flex justify-between gap-3"><p class="font-semibold">{{ $template->name }} v{{ $template->version }}</p><span class="text-xs {{ $template->is_default ? 'text-emerald-700' : 'text-slate-500' }}">{{ $template->is_default ? 'Default' : ($template->is_active ? 'Aktif' : 'Nonaktif') }}</span></div><p class="mt-2 text-sm text-slate-500">{{ $template->sections->count() }} bagian · {{ $template->description }}</p><p class="mt-2 text-xs text-slate-500">{{ $template->sections->pluck('title')->join(' · ') }}</p>@if($canManage)<form method="POST" action="{{ route('masters.toggle', ['type' => 'template', 'id' => $template->id]) }}" class="mt-3">@csrf<button type="submit" class="text-xs font-semibold text-sky-700">{{ $template->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>@endif</div>@empty<p class="text-sm text-slate-500">Belum ada template.</p>@endforelse</div></x-card>
        <x-card class="p-6"><h3 class="text-lg font-bold">Kategori biaya</h3><div class="mt-4 space-y-2">@foreach ($categories as $category)<div class="flex justify-between gap-3 rounded-xl bg-slate-50 px-4 py-3 text-sm"><span>{{ $category->code }} · {{ $category->name }}<span class="block text-xs text-slate-500">{{ $category->requires_receipt ? 'Wajib bukti' : 'Bukti opsional' }}</span></span>@if($canManage)<form method="POST" action="{{ route('masters.toggle', ['type' => 'category', 'id' => $category->id]) }}">@csrf<button type="submit" class="text-xs font-semibold text-sky-700">{{ $category->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>@endif</div>@endforeach</div></x-card>
        <x-card class="p-6"><h3 class="text-lg font-bold">Satuan</h3><div class="mt-4 space-y-2">@foreach ($measurementUnits as $unit)<div class="flex justify-between gap-2 rounded-xl bg-slate-100 px-3 py-2 text-sm"><span>{{ $unit->code }} · {{ $unit->name }}</span>@if($canManage)<form method="POST" action="{{ route('masters.toggle', ['type' => 'measurement-unit', 'id' => $unit->id]) }}">@csrf<button type="submit" class="text-xs font-semibold text-sky-700">{{ $unit->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>@endif</div>@endforeach</div></x-card>
    </div>
</div>
@endsection
