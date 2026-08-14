@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <div><p class="text-sm font-medium text-sky-700">Akun saya</p><h2 class="mt-1 text-3xl font-bold">Profil & keamanan</h2></div>
    <x-card class="p-6">
        <h3 class="text-lg font-bold">Identitas</h3>
        <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="mt-5 space-y-4">
            @csrf @method('PUT')
            <div class="flex items-center gap-4 rounded-2xl bg-slate-50 p-4"><div class="grid h-14 w-14 place-items-center overflow-hidden rounded-2xl bg-sky-100 font-bold text-sky-800">@if($user->avatarFile)<img src="{{ route('files.preview', $user->avatarFile) }}" alt="Foto profil {{ $user->name }}" class="h-full w-full object-cover">@else{{ str($user->name)->substr(0,1)->upper() }}@endif</div><div><p class="font-semibold">{{ $user->name }}</p><p class="text-xs text-slate-500">Foto disimpan private dan hanya dapat diakses pemilik.</p></div></div>
            <label class="block text-sm font-semibold" for="avatar_file">Foto profil<input id="avatar_file" name="avatar_file" type="file" accept=".jpg,.jpeg,.png,.webp" class="mt-2 block w-full text-sm"></label>
            <label class="block text-sm font-semibold">Nama<input name="name" value="{{ old('name',$user->name) }}" required class="mt-2 h-11 w-full rounded-xl border border-slate-300 px-4"></label>
            <label class="block text-sm font-semibold">Email<p class="mt-2 rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-600">{{ $user->email }}</p></label>
            <label class="block text-sm font-semibold">Nomor kontak<input name="phone" value="{{ old('phone',$user->phone) }}" class="mt-2 h-11 w-full rounded-xl border border-slate-300 px-4"></label>
            <label class="block text-sm font-semibold">Nomor pegawai<input name="employee_number" value="{{ old('employee_number',$user->employee_number) }}" class="mt-2 h-11 w-full rounded-xl border border-slate-300 px-4"></label>
            <x-button>Simpan profil</x-button>
        </form>
    </x-card>
    <x-card class="p-6"><h3 class="text-lg font-bold">Ganti kata sandi</h3><form method="POST" action="{{ route('profile.password') }}" class="mt-5 space-y-4">@csrf @method('PUT')<label class="block text-sm font-semibold">Kata sandi saat ini<input name="current_password" type="password" required class="mt-2 h-11 w-full rounded-xl border border-slate-300 px-4"></label><label class="block text-sm font-semibold">Kata sandi baru<input name="password" type="password" required class="mt-2 h-11 w-full rounded-xl border border-slate-300 px-4"></label><label class="block text-sm font-semibold">Konfirmasi kata sandi<input name="password_confirmation" type="password" required class="mt-2 h-11 w-full rounded-xl border border-slate-300 px-4"></label><x-button variant="outline">Perbarui kata sandi</x-button></form></x-card>
</div>
@endsection
