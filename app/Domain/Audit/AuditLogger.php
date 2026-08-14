<?php

namespace App\Domain\Audit;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

final class AuditLogger
{
    public function record(string $action, ?Model $auditable = null, ?array $before = null, ?array $after = null, ?int $actorId = null): AuditLog
    {
        $requestId = request()->attributes->get('request_id') ?: (string) Str::uuid();

        return AuditLog::create([
            'request_id' => $requestId,
            'actor_id' => $actorId ?: Auth::id(),
            'action' => $action,
            'auditable_type' => $auditable?->getMorphClass(),
            'auditable_id' => $auditable?->getKey(),
            'before_json' => $this->sanitize($before),
            'after_json' => $this->sanitize($after),
            'ip_address' => request()->ip(),
            'user_agent' => str(request()->userAgent())->limit(500)->toString(),
            'occurred_at' => now('UTC'),
        ]);
    }

    private function sanitize(?array $payload): ?array
    {
        if ($payload === null) {
            return null;
        }

        $blocked = ['password', 'password_confirmation', 'remember_token', 'token', 'token_hash', 'contents', 'file_contents'];
        array_walk_recursive($payload, function (&$value, $key) use ($blocked): void {
            if (in_array(strtolower((string) $key), $blocked, true)) {
                $value = '[REDACTED]';
            }
        });

        return $payload;
    }
}
