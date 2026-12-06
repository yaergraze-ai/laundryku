<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;

class AuditLogService
{
    public function record(
        string $action,
        ?string $targetType = null,
        ?int $targetId = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?User $actor = null,
        ?int $outletId = null,
        ?Request $request = null,
    ): AuditLog {
        $req = $request ?? request();
        $user = $actor ?? ($req?->user());

        return AuditLog::create([
            'user_id' => $user?->id,
            'actor_name' => $user?->name ?? 'Sistem / Tamu',
            'actor_role' => $user?->role ?? 'guest',
            'outlet_id' => $outletId ?? $user?->outlet_id,
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => $req?->ip(),
            'user_agent' => $req ? mb_substr((string) $req->userAgent(), 0, 250) : null,
        ]);
    }
}
