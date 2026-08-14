<?php

namespace App\Providers;

use App\Models\File;
use App\Models\Lpj;
use App\Policies\FilePolicy;
use App\Policies\LpjPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [Lpj::class => LpjPolicy::class, File::class => FilePolicy::class];

    public function boot(): void
    {
        Gate::before(function ($user, string $ability): ?bool {
            return $user->hasRole('super_admin') ? true : null;
        });
    }
}
