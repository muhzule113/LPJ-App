@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-6xl space-y-6">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <a href="{{ route('lpj.edit', $lpj) }}" class="text-sm font-semibold text-sky-700">← Kembali ke penyusunan</a>
            <p class="mt-5 text-sm font-medium text-sky-700">Anggaran</p>
            <h2 class="mt-1 text-3xl font-bold">Impor dari Excel/CSV</h2>
            <p class="mt-2 text-sm text-slate-500">{{ $lpj->title }} · file hanya dibaca untuk preview dan tidak disimpan ke public storage.</p>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(280px,360px)]">
        <x-card class="p-6 sm:p-8">
            <h3 class="text-lg font-bold">1. Unggah & validasi</h3>
            <p class="mt-1 text-sm text-slate-500">Gunakan XLSX, XLS, atau CSV maksimum 10 MB. Sistem memvalidasi setiap baris sebelum commit.</p>
            <form method="POST" action="{{ route('lpj.budget-import.preview', $lpj) }}" enctype="multipart/form-data" class="mt-6 space-y-4">
                @csrf
                <label class="block text-sm font-semibold" for="budget-file">File anggaran
                    <input id="budget-file" name="file" type="file" accept=".xlsx,.xls,.csv" required class="mt-2 block min-h-11 w-full rounded-xl border border-slate-300 px-3 py-3 text-sm">
                </label>
                <p class="text-xs text-slate-500">Header wajib: <code>Kategori</code>, <code>Uraian</code>, <code>Volume</code>, <code>Harga Satuan</code>. Header opsional: <code>Kode</code>, <code>Satuan</code>.</p>
                <x-button type="submit">Validasi & tampilkan preview</x-button>
            </form>
        </x-card>

        <x-card class="p-6">
            <h3 class="text-lg font-bold">Format kolom</h3>
            <div class="mt-4 overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="border-b border-slate-200 text-xs uppercase text-slate-500"><tr><th class="py-2 pr-4">Kolom</th><th class="py-2">Aturan</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr><td class="py-2 pr-4 font-semibold">Kategori</td><td class="py-2">Kode atau nama aktif</td></tr>
                        <tr><td class="py-2 pr-4 font-semibold">Uraian</td><td class="py-2">Wajib</td></tr>
                        <tr><td class="py-2 pr-4 font-semibold">Volume</td><td class="py-2">&gt; 0</td></tr>
                        <tr><td class="py-2 pr-4 font-semibold">Harga Satuan</td><td class="py-2">&ge; 0</td></tr>
                        <tr><td class="py-2 pr-4 font-semibold">Satuan</td><td class="py-2">Kode/nama aktif, opsional</td></tr>
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>

    @isset($preview)
        <x-card class="overflow-hidden">
            <div class="flex flex-col justify-between gap-3 border-b border-slate-200 px-6 py-5 sm:flex-row sm:items-center">
                <div><h3 class="text-lg font-bold">2. Preview & commit</h3><p class="text-sm text-slate-500">{{ count($preview['rows']) }} baris valid · {{ count($preview['errors']) }} baris bermasalah</p></div>
                @if($preview['errors'] === [] && $preview['rows'] !== [])
                    <form method="POST" action="{{ route('lpj.budget-import.commit', $lpj) }}" onsubmit="return confirm('Tambahkan seluruh baris valid ke anggaran LPJ?')">
                        @csrf
                        <x-button type="submit">Commit {{ count($preview['rows']) }} item</x-button>
                    </form>
                @endif
            </div>
            @if($preview['errors'] !== [])
                <div class="border-b border-red-100 bg-red-50 px-6 py-4 text-sm text-red-800">
                    <p class="font-semibold">Perbaiki baris berikut lalu unggah ulang:</p>
                    <ul class="mt-2 list-disc space-y-1 pl-5">@foreach($preview['errors'] as $error)<li>Baris {{ $error['row'] }}: {{ $error['message'] }}</li>@endforeach</ul>
                </div>
            @endif
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-6 py-3">#</th><th class="px-6 py-3">Kategori</th><th class="px-6 py-3">Uraian</th><th class="px-6 py-3">Volume</th><th class="px-6 py-3">Satuan</th><th class="px-6 py-3">Harga satuan</th><th class="px-6 py-3">Subtotal</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($preview['rows'] as $index => $row)
                            <tr><td class="px-6 py-3">{{ $index + 1 }}</td><td class="px-6 py-3">{{ $row['category_label'] }}</td><td class="px-6 py-3">{{ $row['description'] }}</td><td class="px-6 py-3">{{ $row['volume'] }}</td><td class="px-6 py-3">{{ $row['unit_label'] ?: '—' }}</td><td class="px-6 py-3 whitespace-nowrap">@money($row['unit_price'])</td><td class="px-6 py-3 whitespace-nowrap font-semibold">@money($row['subtotal'])</td></tr>
                        @empty
                            <tr><td colspan="7" class="px-6 py-10 text-center text-slate-500">Tidak ada baris valid.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
    @endisset
</div>
@endsection
