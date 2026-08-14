@extends('layouts.app')
@section('content')
<div class="space-y-6">
    <div><p class="text-sm font-medium text-sky-700">White-label</p><h2 class="mt-1 text-3xl font-bold">Pengaturan instansi</h2><p class="mt-2 text-sm text-slate-500">Identitas dan warna baru berlaku untuk dokumen baru; snapshot lama tetap utuh.</p></div>
    <div class="grid gap-6 lg:grid-cols-[minmax(0,7fr)_minmax(280px,5fr)]">
        <x-card class="p-6">
            <form method="POST" action="{{ route('settings.organization.update') }}" enctype="multipart/form-data" class="space-y-6">
                @csrf @method('PUT')
                <div><h3 class="text-lg font-bold">Identitas</h3><div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <label class="text-sm font-semibold sm:col-span-2">Nama instansi<input name="name" value="{{ old('name', $organization->name) }}" required class="mt-2 h-11 w-full rounded-xl border border-slate-300 px-4"></label>
                    <label class="text-sm font-semibold">Singkatan<input name="short_name" value="{{ old('short_name', $organization->short_name) }}" class="mt-2 h-11 w-full rounded-xl border border-slate-300 px-4"></label>
                    <label class="text-sm font-semibold">Identitas legal<input name="legal_identifier" value="{{ old('legal_identifier', $organization->legal_identifier) }}" class="mt-2 h-11 w-full rounded-xl border border-slate-300 px-4"></label>
                    <label class="text-sm font-semibold sm:col-span-2">Alamat<textarea name="address" rows="3" class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3">{{ old('address', $organization->address) }}</textarea></label>
                    <label class="text-sm font-semibold">Telepon<input name="phone" value="{{ old('phone', $organization->phone) }}" class="mt-2 h-11 w-full rounded-xl border border-slate-300 px-4"></label>
                    <label class="text-sm font-semibold">Email<input name="email" type="email" value="{{ old('email', $organization->email) }}" class="mt-2 h-11 w-full rounded-xl border border-slate-300 px-4"></label>
                    <label class="text-sm font-semibold sm:col-span-2">Website<input name="website" type="url" value="{{ old('website', $organization->website) }}" placeholder="https://" class="mt-2 h-11 w-full rounded-xl border border-slate-300 px-4"></label>
                </div></div>
                <div><h3 class="text-lg font-bold">Logo & kop surat</h3><p class="mt-1 text-sm text-slate-500">File disimpan private dan disalin ke snapshot saat dokumen dibuat.</p><div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <label class="text-sm font-semibold">Logo (JPG/PNG/WebP)<input name="logo_file" type="file" accept=".jpg,.jpeg,.png,.webp" class="mt-2 block w-full text-sm"></label>
                    <label class="text-sm font-semibold">Kop surat (PDF/gambar)<input name="letterhead_file" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp" class="mt-2 block w-full text-sm"></label>
                </div></div>
                <div><h3 class="text-lg font-bold">Tema, lokal & dokumen</h3><div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <label class="text-sm font-semibold">Warna utama<input name="primary_color" type="color" value="{{ old('primary_color', $organization->settings?->primary_color ?? '#078BD2') }}" class="mt-2 h-11 w-full rounded-xl border border-slate-300 p-1"></label>
                    <label class="text-sm font-semibold">Warna sekunder<input name="secondary_color" type="color" value="{{ old('secondary_color', $organization->settings?->secondary_color ?? '#0756C9') }}" class="mt-2 h-11 w-full rounded-xl border border-slate-300 p-1"></label>
                    <label class="text-sm font-semibold">Zona waktu<input name="timezone" value="{{ old('timezone', $organization->settings?->timezone ?? 'Asia/Makassar') }}" required class="mt-2 h-11 w-full rounded-xl border border-slate-300 px-4"></label>
                    <label class="text-sm font-semibold">Locale<input name="locale" value="{{ old('locale', $organization->settings?->locale ?? 'id') }}" required class="mt-2 h-11 w-full rounded-xl border border-slate-300 px-4"></label>
                    <label class="text-sm font-semibold">Mata uang<input name="currency_code" value="{{ old('currency_code', $organization->settings?->currency_code ?? 'IDR') }}" maxlength="3" required class="mt-2 h-11 w-full rounded-xl border border-slate-300 px-4"></label>
                    <label class="text-sm font-semibold">Nama pengirim email<input name="mail_from_name" value="{{ old('mail_from_name', $organization->settings?->mail_from_name ?? $organization->name) }}" class="mt-2 h-11 w-full rounded-xl border border-slate-300 px-4"></label>
                    <label class="text-sm font-semibold sm:col-span-2">Footer dokumen<textarea name="document_footer" rows="2" class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3">{{ old('document_footer', $organization->settings?->document_footer) }}</textarea></label>
                </div></div>
                <x-button>Simpan pengaturan</x-button>
            </form>
        </x-card>
        <x-card class="h-fit overflow-hidden"><div class="bg-gradient-to-br from-cyan-400 via-sky-600 to-blue-800 p-6 text-white"><p class="text-sm text-cyan-100">Preview tema</p><h3 class="mt-2 text-2xl font-bold">{{ $organization->name }}</h3><p class="mt-2 text-sm text-cyan-50">Tampilan sidebar, tombol, dan status mengikuti token white-label.</p></div><div class="space-y-4 p-6"><div class="rounded-xl border border-slate-200 p-4"><p class="text-sm font-semibold">Tombol utama</p><div class="mt-3 h-10 rounded-xl bg-[var(--brand-primary)]"></div></div><div class="rounded-xl border border-slate-200 p-4"><p class="text-sm font-semibold">Kartu informasi</p><div class="mt-3 h-16 rounded-xl bg-slate-50"></div></div><p class="text-xs text-slate-500">Logo aktif: {{ $organization->logo_file_id ? 'tersimpan private' : 'belum diatur' }} · Kop surat: {{ $organization->letterhead_file_id ? 'tersimpan private' : 'belum diatur' }}</p></div></x-card>
    </div>
</div>
@endsection
