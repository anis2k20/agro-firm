<?php

namespace App\Support;

use App\Models\Activity;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

final class AuditLogger
{
    /**
     * @param  array<string, mixed>  $oldValues
     * @param  array<string, mixed>  $newValues
     */
    public static function log(
        string $action,
        ?Model $subject = null,
        array $oldValues = [],
        array $newValues = [],
        ?int $actorId = null,
        ?string $description = null,
    ): Activity {
        $actorId ??= Auth::id();
        $request = app()->bound('request') ? request() : null;
        $ipAddress = $request?->ip();
        $userAgent = $request?->userAgent();

        return Activity::create([
            'log_name' => 'audit',
            'description' => $description ?? $action,
            'event' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'causer_type' => $actorId !== null ? (new User)->getMorphClass() : null,
            'causer_id' => $actorId,
            'attribute_changes' => [
                'old' => $oldValues,
                'attributes' => $newValues,
            ],
            'properties' => [
                'old' => $oldValues,
                'new' => $newValues,
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
            ],
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
        ]);
    }
}
