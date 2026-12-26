<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;

class SecurityAuditLogger
{
    public function log(Request $request, string $action, ?User $target = null, ?array $newValues = null): void
    {
        AuditLog::query()->create([
            'actor_id' => $request->user()?->id ?? $target?->id,
            'action' => $action,
            'target_type' => $target ? User::class : null,
            'target_id' => $target?->id,
            'old_values' => null,
            'new_values' => $newValues,
            'ip_hash' => hash_hmac(
                'sha256',
                (string) $request->ip(),
                (string) config('dinozlink.visitor_hash_key')
            ),
        ]);
    }
}
