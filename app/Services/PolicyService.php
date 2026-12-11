<?php

namespace App\Services;

use App\Models\PolicyAcceptance;
use App\Models\PolicyPage;
use App\Models\PolicyVersion;
use Illuminate\Support\Facades\DB;

class PolicyService
{
    /**
     * Record acceptance of every policy currently required for a context (signup, reseller_signup, checkout):
     * policy version, IP address, date/time and browser (user agent).
     */
    public function recordRequired(string $userType, int $userId, string $context, ?string $ip, ?string $userAgent = null): void
    {
        $userAgent ??= request()?->userAgent();
        foreach (PolicyPage::requiredFor($context) as $page) {
            PolicyAcceptance::create([
                'user_type' => $userType, 'user_id' => $userId, 'policy_page_id' => $page->id,
                'policy_version_id' => $page->current_version_id, 'context' => $context, 'ip' => $ip, 'accepted_at' => now(),
                'user_agent' => $userAgent !== null ? mb_substr($userAgent, 0, 500) : null,
            ]);
        }
    }

    /** Policies whose current version requires re-acceptance and the user hasn't accepted yet. */
    public function pendingReacceptance(string $userType, int $userId, string $context)
    {
        return PolicyPage::requiredFor($context)->filter(function (PolicyPage $p) use ($userType, $userId) {
            $v = $p->currentVersion;
            if (! $v?->requires_reacceptance) {
                return false;
            }

            return ! PolicyAcceptance::where(['user_type' => $userType, 'user_id' => $userId, 'policy_version_id' => $v->id])->exists();
        });
    }

    public function publishVersion(PolicyPage $page, string $content, string $effectiveDate, bool $requiresReacceptance): PolicyVersion
    {
        return DB::transaction(function () use ($page, $content, $effectiveDate, $requiresReacceptance) {
            $version = $page->versions()->create([
                'version' => (int) $page->versions()->lockForUpdate()->max('version') + 1,
                'content' => clean($content), 'effective_date' => $effectiveDate, 'requires_reacceptance' => $requiresReacceptance,
            ]);
            $page->update(['current_version_id' => $version->id]);
            app(AuditLogger::class)->log('policy.published', $page, null, ['version' => $version->version]);

            return $version;
        });
    }
}
