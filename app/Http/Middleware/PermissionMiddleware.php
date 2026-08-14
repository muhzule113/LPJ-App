<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PermissionMiddleware
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        foreach ($permissions as $permission) {
            if (! $request->user()?->hasPermission($permission)) {
                abort(403, 'Anda tidak memiliki izin untuk tindakan ini.');
            }
        }

        return $next($request);
    }
}
