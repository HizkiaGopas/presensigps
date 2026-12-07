<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditLogger
{
    public function catat(string $action, Model $target, ?array $oldValues = null, ?array $newValues = null): AuditLog
    {
        [$actorType, $actorId] = $this->aktor();

        return AuditLog::create([
            'actor_type' => $actorType,
            'actor_id' => $actorId,
            'action' => $action,
            'target_type' => $target->getMorphClass(),
            'target_id' => (string) $target->getKey(),
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => request()?->ip(),
        ]);
    }

    private function aktor(): array
    {
        foreach (['web', 'dosen', 'karyawan'] as $guard) {
            $pengguna = Auth::guard($guard)->user();

            if ($pengguna) {
                return [
                    $pengguna->getMorphClass(),
                    (string) $pengguna->getAuthIdentifier(),
                ];
            }
        }

        return [null, null];
    }
}
