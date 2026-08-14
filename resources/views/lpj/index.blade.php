@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div><p class="text-sm font-medium text-sky-700">Ruang kerja</p><h2 class="mt-1 text-3xl font-bold">Semua LPJ</h2><p class="mt-2 text-sm text-slate-500">Cari, saring, dan buka laporan sesuai cakupan unit Anda.</p></div>
        @can('create', \App\Models\Lpj::class)<x-button href="{{ route('lpj.create') }}">+ Buat LPJ</x-button>@endcan
    </div>

    <x-card class="p-4">
        <form method="GET" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-6">
            <label class="text-sm font-semibold sm:col-span-2 xl:col-span-3">Cari nomor, judul, atau kode
                <input name="q" value="{{ request('q') }}" placeholder="Contoh: lokakarya atau LPJ/…" class="mt-2 h-11 w-full rounded-xl border border-slate-300 px-4">
            </label>
            <label class="text-sm font-semibold">Status<select name="status" class="mt-2 h-11 w-full rounded-xl border border-slate-300 px-3"><option value="">Semua status</option>@foreach($statuses as $status)<option value="{{ $status->value }}" @selected(request('status')===$status->value)>{{ $status->label() }}</option>@endforeach</select></label>
            <label class="text-sm font-semibold">Tahun<select name="fiscal_year" class="mt-2 h-11 w-full rounded-xl border border-slate-300 px-3"><option value="">Semua tahun</option>@foreach($fiscalYears as $year)<option value="{{ $year->id }}" @selected(request('fiscal_year')==$year->id)>{{ $year->year }}</option>@endforeach</select></label>
            <label class="text-sm font-semibold">Unit<select name="unit_id" class="mt-2 h-11 w-full rounded-xl border border-slate-300 px-3"><option value="">Semua unit</option>@foreach($units as $unit)<option value="{{ $unit->id }}" @selected(request('unit_id')==$unit->id)>{{ $unit->name }}</option>@endforeach</select></label>
            <label class="text-sm font-semibold">Program<select name="program_id" class="mt-2 h-11 w-full rounded-xl border border-slate-300 px-3"><option value="">Semua program</option>@foreach($programs as $program)<option value="{{ $program->id }}" @selected(request('program_id')==$program->id)>{{ $program->name }}</option>@endforeach</select></label>
            <label class="text-sm font-semibold">PIC<input name="pic" value="{{ request('pic') }}" class="mt-2 h-11 w-full rounded-xl border border-slate-300 px-3"></label>
            <label class="text-sm font-semibold">Mulai dari<input name="date_from" value="{{ request('date_from') }}" type="date" class="mt-2 h-11 w-full rounded-xl border border-slate-300 px-3"></label>
            <label class="text-sm font-semibold">Selesai sampai<input name="date_to" value="{{ request('date_to') }}" type="date" class="mt-2 h-11 w-full rounded-xl border border-slate-300 px-3"></label>
            <label class="text-sm font-semibold">Anggaran minimum<input name="budget_min" value="{{ request('budget_min') }}" inputmode="decimal" class="mt-2 h-11 w-full rounded-xl border border-slate-300 px-3"></label>
            <label class="text-sm font-semibold">Anggaran maksimum<input name="budget_max" value="{{ request('budget_max') }}" inputmode="decimal" class="mt-2 h-11 w-full rounded-xl border border-slate-300 px-3"></label>
            <label class="text-sm font-semibold">Realisasi minimum<input name="realization_min" value="{{ request('realization_min') }}" inputmode="decimal" class="mt-2 h-11 w-full rounded-xl border border-slate-300 px-3"></label>
            <label class="text-sm font-semibold">Realisasi maksimum<input name="realization_max" value="{{ request('realization_max') }}" inputmode="decimal" class="mt-2 h-11 w-full rounded-xl border border-slate-300 px-3"></label>
            <label class="text-sm font-semibold">Urutkan<select name="sort" class="mt-2 h-11 w-full rounded-xl border border-slate-300 px-3"><option value="updated_at" @selected(request('sort','updated_at')==='updated_at')>Terbaru</option><option value="starts_at" @selected(request('sort')==='starts_at')>Tanggal kegiatan</option><option value="title" @selected(request('sort')==='title')>Judul</option><option value="status" @selected(request('sort')==='status')>Status</option></select></label>
            <label class="text-sm font-semibold">Arah<select name="direction" class="mt-2 h-11 w-full rounded-xl border border-slate-300 px-3"><option value="desc" @selected(request('direction','desc')==='desc')>Menurun</option><option value="asc" @selected(request('direction')==='asc')>Menaik</option></select></label>
            <label class="flex items-center gap-2 self-end text-sm font-semibold xl:col-span-2"><input type="checkbox" name="over_budget" value="1" @checked(request('over_budget')) class="rounded border-slate-300 text-sky-600"> Hanya over-budget</label>
            <div class="flex items-end gap-2 sm:col-span-2 xl:col-span-2"><x-button type="submit">Terapkan filter</x-button><x-button href="{{ route('lpj.index') }}" variant="ghost">Reset</x-button></div>
        </form>
    </x-card>

    <x-card class="overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-6 py-5"><p class="text-sm text-slate-500">{{ $lpjs->total() }} LPJ ditemukan</p><div class="flex flex-wrap items-center gap-4"><a href="{{ route('approvals.index') }}" class="text-sm font-semibold text-sky-700">Antrean persetujuan →</a>@if(auth()->user()->hasPermission('exports.create'))<a href="{{ route('lpj.results.export', request()->query()) }}" class="text-sm font-semibold text-sky-700">Ekspor hasil CSV ↓</a>@endif</div></div>
        <div class="hidden overflow-x-auto md:block"><table class="min-w-full text-left text-sm"><thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-6 py-3">Nomor / Judul</th><th class="px-6 py-3">Unit</th><th class="px-6 py-3">PIC</th><th class="px-6 py-3">Periode</th><th class="px-6 py-3">Anggaran</th><th class="px-6 py-3">Realisasi</th><th class="px-6 py-3">Status</th><th class="px-6 py-3">Aksi</th></tr></thead><tbody class="divide-y divide-slate-100">
            @forelse($lpjs as $lpj)
                <tr class="hover:bg-slate-50"><td class="px-6 py-4"><a class="font-semibold text-slate-900 hover:text-sky-700" href="{{ route('lpj.show', $lpj) }}">{{ $lpj->official_number ?: $lpj->draft_number }}</a><p class="mt-1 max-w-xs truncate text-xs text-slate-500">{{ $lpj->title }}</p></td><td class="px-6 py-4">{{ $lpj->unit->name }}</td><td class="px-6 py-4">{{ $lpj->responsibleUser?->name ?: '—' }}</td><td class="whitespace-nowrap px-6 py-4 text-slate-600">{{ $lpj->starts_at->format('d/m/Y') }} – {{ $lpj->ends_at->format('d/m/Y') }}</td><td class="whitespace-nowrap px-6 py-4">@money($lpj->totalBudget())</td><td class="whitespace-nowrap px-6 py-4">@money($lpj->totalRealization())</td><td class="px-6 py-4"><x-status-badge :status="$lpj->status" /></td><td class="px-6 py-4"><a href="{{ route('lpj.show', $lpj) }}" class="font-semibold text-sky-700">Buka</a></td></tr>
            @empty
                <tr><td colspan="8" class="px-6 py-14 text-center text-slate-500">Belum ada LPJ. Buat draft pertama untuk memulai.</td></tr>
            @endforelse
        </tbody></table></div>
        <div class="divide-y divide-slate-100 md:hidden">@forelse($lpjs as $lpj)<a href="{{ route('lpj.show', $lpj) }}" class="block p-5 hover:bg-slate-50"><div class="flex items-start justify-between gap-3"><div><p class="font-semibold">{{ $lpj->title }}</p><p class="mt-1 text-xs text-slate-500">{{ $lpj->official_number ?: $lpj->draft_number }}</p></div><x-status-badge :status="$lpj->status" /></div><dl class="mt-4 grid grid-cols-2 gap-3 text-sm"><div><dt class="text-xs text-slate-500">Unit</dt><dd>{{ $lpj->unit->name }}</dd></div><div><dt class="text-xs text-slate-500">PIC</dt><dd>{{ $lpj->responsibleUser?->name ?: '—' }}</dd></div><div><dt class="text-xs text-slate-500">Realisasi</dt><dd>@money($lpj->totalRealization())</dd></div></dl></a>@empty<div class="p-10 text-center text-slate-500">Belum ada LPJ.</div>@endforelse</div>
        @if($lpjs->hasPages())<div class="border-t border-slate-200 px-6 py-4">{{ $lpjs->links() }}</div>@endif
    </x-card>
</div>
@endsection
