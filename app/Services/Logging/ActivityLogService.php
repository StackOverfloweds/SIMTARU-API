<?php

namespace App\Services\Logging;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class ActivityLogService
{
    public function log(
        string $action,
        string $module,
        ?string $description = null,
        ?Model $subject = null,
        array $properties = [],
        ?User $actor = null
    ): ActivityLog {
        return ActivityLog::create([
            'user_id' => $actor?->getKey() ?? Auth::id(),
            'action' => $action,
            'module' => $module,
            'description' => $description,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'ip_address' => request()->ip(),
            'properties' => $properties ?: null,
            'created_at' => now(),
        ]);
    }
}
