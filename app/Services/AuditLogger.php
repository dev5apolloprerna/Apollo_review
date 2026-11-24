<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class AuditLogger
{
    private const REDACT = ['password', 'remember_token', 'two_factor_secret', 'account_number', 'pan', 'ifsc', 'upi_id', 'value'];

    public function log(string $action, ?Model $subject = null, ?array $before = null, ?array $after = null, ?string $reason = null): AuditLog
    {
        [$type, $id] = $this->actor();

        return AuditLog::create([
            'actor_type' => $type,
            'actor_id' => $id,
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'before' => $before ? $this->redact($before) : null,
            'after' => $after ? $this->redact($after) : null,
            'reason' => $reason,
            'ip' => app()->runningInConsole() ? null : request()->ip(),
        ]);
    }

    /** @return array{0:string,1:?int} */
    public function actor(): array
    {
        foreach (['admin', 'reseller', 'web'] as $guard) {
            if (auth($guard)->check()) {
                return [$guard === 'web' ? 'customer' : $guard, auth($guard)->id()];
            }
        }

        return ['system', null];
    }

    private function redact(array $data): array
    {
        foreach (self::REDACT as $k) {
            if (Arr::has($data, $k)) {
                $data[$k] = '[redacted]';
            }
        }

        return $data;
    }
}
