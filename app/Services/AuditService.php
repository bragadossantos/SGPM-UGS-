<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;

class AuditService
{
    public function log(?User $user, string $action, string $entityType, ?string $entityCode = null, array $details = []): AuditLog
    {
        return AuditLog::create([
            'user_id' => $user?->id,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_code' => $entityCode,
            'details' => $details,
            'ip_address' => request()?->ip(),
        ]);
    }
}
