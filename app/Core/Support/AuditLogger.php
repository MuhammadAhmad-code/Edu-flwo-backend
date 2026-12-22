<?php

namespace App\Core\Support;

use App\Modules\Administration\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

final class AuditLogger
{
    public static function log(
        string $action,
        ?string $auditableType = null,
        ?int $auditableId = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?int $actorId = null,
        ?string $actorRole = null,
        ?Request $request = null,
    ): AuditLog {
        $user = Auth::user();
        $req = $request ?? (app()->bound('request') ? request() : null);

        return AuditLog::query()->create([
            'actor_id' => $actorId ?? $user?->id,
            'actor_role' => $actorRole ?? ($user ? implode(',', $user->roleNames()) : null),
            'action' => $action,
            'auditable_type' => $auditableType,
            'auditable_id' => $auditableId,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => $req?->ip(),
            'user_agent' => $req?->userAgent(),
        ]);
    }
}
