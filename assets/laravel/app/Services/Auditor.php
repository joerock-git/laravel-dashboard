<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class Auditor
{
    public static function log(string $action, ?Model $subject = null, ?array $old = null, ?array $new = null): void
    {
        AuditLog::create([
            'user_id'      => Auth::id(),
            'action'       => $action,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id'   => $subject?->getKey(),
            'old_values'   => $old,
            'new_values'   => $new,
            'ip_address'   => Request::instance()?->ip(),
            'created_at'   => now(),
        ]);
    }
}
