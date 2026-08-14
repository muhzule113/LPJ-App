<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'employee_number', 'phone', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasPublicId, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'model_has_roles', 'model_id', 'role_id')
            ->wherePivot('model_type', self::class);
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'model_has_permissions', 'model_id', 'permission_id')
            ->wherePivot('model_type', self::class);
    }

    public function unitAssignments(): HasMany
    {
        return $this->hasMany(UserUnitAssignment::class);
    }

    public function avatarFile(): BelongsTo
    {
        return $this->belongsTo(File::class, 'avatar_file_id');
    }

    public function lpjs(): HasMany
    {
        return $this->hasMany(Lpj::class, 'created_by');
    }

    public function hasRole(string $role): bool
    {
        return $this->roles()->where('roles.name', $role)->exists();
    }

    public function hasAnyRole(array $roles): bool
    {
        return $this->roles()->whereIn('roles.name', $roles)->exists();
    }

    public function hasPermission(string $permission): bool
    {
        return $this->hasAnyRole(['super_admin']) ||
            $this->permissions()->where('permissions.name', $permission)->exists() ||
            $this->roles()->whereHas('permissions', fn ($query) => $query->where('permissions.name', $permission))->exists();
    }

    public function canAccessUnit(int|Unit $unit, string $scope = 'unit'): bool
    {
        $unitId = $unit instanceof Unit ? $unit->getKey() : $unit;

        if ($this->hasAnyRole(['super_admin', 'admin_instansi'])) {
            return true;
        }

        $assignments = $this->unitAssignments()->get();

        foreach ($assignments as $assignment) {
            if ($assignment->unit_id === $unitId || ($assignment->scope === 'subtree' && $unit instanceof Unit && $unit->isDescendantOf($assignment->unit_id))) {
                return $scope === 'own' ? $assignment->scope === 'own' : true;
            }
        }

        return false;
    }
}
