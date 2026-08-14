<?php

namespace App\Http\Controllers;

use App\Domain\Audit\AuditLogger;
use App\Domain\Documents\FileStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(Request $request, FileStorageService $files, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:255'], 'phone' => ['nullable', 'string', 'max:30'], 'employee_number' => ['nullable', 'string', 'max:100'], 'avatar_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120']]);
        $user = $request->user();
        $before = $user->only(['name', 'phone', 'employee_number', 'avatar_file_id']);
        $user->update(collect($data)->only(['name', 'phone', 'employee_number'])->all());
        if ($request->hasFile('avatar_file')) {
            $avatar = $files->store($request->file('avatar_file'), $user->id, 'users/'.$user->public_id.'/avatar');
            $user->update(['avatar_file_id' => $avatar->id]);
        }
        $audit->record('profile.updated', $user, $before, $user->fresh()->only(['name', 'phone', 'employee_number', 'avatar_file_id']), $user->id);

        return back()->with('success', 'Profil diperbarui.');
    }

    public function password(Request $request): RedirectResponse
    {
        $data = $request->validate(['current_password' => ['required', 'current_password'], 'password' => ['required', 'confirmed', 'min:8']]);
        $request->user()->update(['password' => Hash::make($data['password'])]);

        return back()->with('success', 'Kata sandi diperbarui.');
    }
}
