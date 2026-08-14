<?php

namespace App\Http\Controllers;

use App\Domain\Audit\AuditLogger;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use App\Models\UserUnitAssignment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->hasPermission('users.manage'), 403);

        return view('users.index', ['users' => User::query()->with(['roles', 'unitAssignments.unit'])->latest()->paginate(20), 'roles' => Role::query()->orderBy('label')->get(), 'units' => Unit::query()->where('is_active', true)->orderBy('name')->get()]);
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('users.manage'), 403);
        $data = $request->validate(['name' => ['required', 'string', 'max:255'], 'email' => ['required', 'email', 'unique:users,email'], 'password' => ['required', 'confirmed', 'min:8'], 'role_id' => ['required', 'exists:roles,id'], 'unit_id' => ['required', 'exists:units,id']]);
        $user = User::create(['name' => $data['name'], 'email' => $data['email'], 'password' => Hash::make($data['password']), 'is_active' => true]);
        $user->roles()->attach($data['role_id'], ['model_type' => User::class]);
        UserUnitAssignment::create(['user_id' => $user->id, 'unit_id' => $data['unit_id'], 'scope' => 'unit', 'is_primary' => true]);
        $audit->record('user.created', $user, null, ['role_id' => $data['role_id'], 'unit_id' => $data['unit_id'], 'is_active' => true], $request->user()->id);
        DB::afterCommit(function () use ($user): void {
            $user->sendEmailVerificationNotification();
        });

        return back()->with('success', 'Pengguna ditambahkan.');
    }

    public function toggle(Request $request, User $user, AuditLogger $audit): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('users.manage'), 403);
        abort_if($user->is($request->user()), 422, 'Anda tidak dapat menonaktifkan akun sendiri.');
        $before = ['is_active' => $user->is_active];
        $user->update(['is_active' => ! $user->is_active]);
        if (! $user->is_active) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }
        $audit->record('user.status_changed', $user, $before, ['is_active' => $user->is_active], $request->user()->id);

        return back()->with('success', $user->is_active ? 'Pengguna diaktifkan.' : 'Pengguna dinonaktifkan.');
    }
}
