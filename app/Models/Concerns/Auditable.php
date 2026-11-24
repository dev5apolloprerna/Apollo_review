<?php

namespace App\Models\Concerns;

use App\Services\AuditLogger;

/** Records create/update/delete of privileged records into audit_logs automatically. */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(fn ($m) => app(AuditLogger::class)->log(class_basename($m).'.created', $m, null, $m->getAttributes()));
        static::updated(function ($m) {
            $changes = $m->getChanges();
            unset($changes['updated_at']);
            if ($changes) {
                app(AuditLogger::class)->log(class_basename($m).'.updated', $m, array_intersect_key($m->getOriginal(), $changes), $changes);
            }
        });
        static::deleted(fn ($m) => app(AuditLogger::class)->log(class_basename($m).'.deleted', $m, $m->getOriginal(), null));
    }
}
