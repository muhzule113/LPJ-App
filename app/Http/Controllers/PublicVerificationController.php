<?php

namespace App\Http\Controllers;

use App\Models\VerificationToken;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\RateLimiter;

class PublicVerificationController extends Controller
{
    public function show(Request $request, string $token): Response
    {
        $key = 'verify:'.$request->ip();
        abort_if(RateLimiter::tooManyAttempts($key, 60), 429, 'Terlalu banyak permintaan. Coba lagi beberapa saat.');
        RateLimiter::hit($key, 60);
        $record = VerificationToken::query()->with('version.lpj.organization')->where('token_hash', hash('sha256', $token))->first();
        if (! $record || ! $record->is_active || $record->revoked_at) {
            return response()->view('verification.show', ['valid' => false, 'snapshot' => null, 'record' => null])->header('X-Robots-Tag', 'noindex, nofollow');
        }
        $record->forceFill(['last_accessed_at' => now('UTC'), 'access_count' => $record->access_count + 1])->save();
        $snapshot = $record->version->snapshot_json;

        return response()->view('verification.show', ['valid' => true, 'snapshot' => $snapshot, 'record' => $record])->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
