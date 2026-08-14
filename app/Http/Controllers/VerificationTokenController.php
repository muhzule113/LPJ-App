<?php

namespace App\Http\Controllers;

use App\Domain\Audit\AuditLogger;
use App\Models\VerificationToken;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class VerificationTokenController extends Controller
{
    public function revoke(Request $request, VerificationToken $verificationToken, AuditLogger $audit): RedirectResponse
    {
        abort_unless($request->user()->hasRole('super_admin'), 403, 'Hanya Super Admin yang dapat mencabut QR.');
        $verificationToken->load('version.lpj');
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        abort_unless($verificationToken->is_active && ! $verificationToken->revoked_at, 422, 'Token QR sudah tidak aktif.');
        $verificationToken->update(['is_active' => false, 'revoked_at' => now('UTC'), 'revoked_by' => $request->user()->id, 'revocation_reason' => trim($data['reason'])]);
        $audit->record('verification_token.revoked', $verificationToken, ['is_active' => true], ['is_active' => false, 'reason' => trim($data['reason'])], $request->user()->id);

        return back()->with('success', 'Token QR dicabut dan histori pencabutannya tersimpan.');
    }
}
