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

    /**
     * Required policies with a version marked "requires re-acceptance" that is newer than the last one this user
     * accepted. A later small correction (not marked) does not cancel the question.
     */
    public function pendingReacceptance(string $userType, int $userId, string $context)
    {
        $pages = PolicyPage::requiredFor($context);
        $accepted = PolicyAcceptance::where(['user_type' => $userType, 'user_id' => $userId])->whereIn('policy_acceptances.policy_page_id', $pages->pluck('id'))
            ->join('policy_versions', 'policy_versions.id', '=', 'policy_acceptances.policy_version_id')
            ->groupBy('policy_acceptances.policy_page_id')->selectRaw('policy_acceptances.policy_page_id as page_id, MAX(policy_versions.version) as v')->pluck('v', 'page_id');
        $needed = PolicyVersion::whereIn('policy_page_id', $pages->pluck('id'))->where('requires_reacceptance', true)
            ->groupBy('policy_page_id')->selectRaw('policy_page_id, MAX(version) as v')->pluck('v', 'policy_page_id');

        return $pages->filter(fn (PolicyPage $p) => (int) ($needed[$p->id] ?? 0) > (int) ($accepted[$p->id] ?? 0))->values();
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
